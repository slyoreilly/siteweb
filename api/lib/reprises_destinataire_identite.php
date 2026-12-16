<?php

declare(strict_types=1);

/**
 * Vérification de l'identité technique du transport reprises-destinataire v1.
 * Compatible PHP 7.4 (curl). Aucun second système d'identité : le destinataire
 * relaie le seul Bearer de la requête entrante au point de contrôle Backend
 *
 *   POST {Backend}/api/reprises/identites/verification-destinataire
 *
 * (contrat backend/docs/syncup/contrats/workflow_identites_techniques_reprises.md,
 * section « Raccord destinataire fileserver »). Seul le principal `backend-reprises`
 * est admis. Lecture fraîche à chaque requête : aucun cache, positif ou négatif.
 *
 * Résultat pour le transport (callback `identite(array $serveur): bool`) :
 *   true                                   autorisé ;
 *   false                                  justificatif absent, mal formé, invalide,
 *                                          expiré ou révoqué (401 identite_refusee) ;
 *   RepriseErreur capacite_insuffisante    principal authentifié sans la capacité
 *                                          de publication (403) ;
 *   RepriseErreur verification_identite_indisponible (rejouable)
 *                                          vérification impossible : panne, délai,
 *                                          réponse non conforme, redirection (503).
 * Toute incertitude ferme l'accès. Le Bearer n'est jamais journalisé.
 */

require_once __DIR__ . '/reprises_destinataire_commun.php';

const REPRISES_IDENTITE_PRODUCTEUR = 'backend-reprises';
const REPRISES_IDENTITE_REPONSE_MAX = 4096;

/**
 * Justificatif Bearer de la requête entrante, au format Backend (`sst_` + 64 hex
 * majuscules, PreuvesIdentiteReprise.EstJustificatif). Null s'il est absent ou mal formé.
 * Sous Apache/mod_php, l'en-tête peut n'apparaître que dans REDIRECT_HTTP_AUTHORIZATION
 * (voir aussi reprisesTransportServeur, qui comble depuis apache_request_headers()).
 */
function reprisesJetonBearer(array $serveur): ?string
{
    $entete = null;
    foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $nom) {
        if (isset($serveur[$nom]) && is_string($serveur[$nom]) && $serveur[$nom] !== '') {
            $entete = $serveur[$nom];
            break;
        }
    }
    // Schéma insensible à la casse (RFC 7235), justificatif strict.
    if ($entete === null || strncasecmp($entete, 'Bearer ', 7) !== 0
        || preg_match('/^sst_[0-9A-F]{64}$/', substr($entete, 7)) !== 1) {
        return null;
    }
    return substr($entete, 7);
}

final class ReprisesVerificationIdentite
{
    /** @var string */
    private $url;
    /** @var array */
    private $options;
    /** @var callable(string,string,array):array{0:int,1:string} */
    private $executeur;

    /**
     * @param array $options
     *   url                 (obligatoire) https://…/api/reprises/identites/verification-destinataire
     *   delaiConnexionMs    2000 par défaut
     *   delaiTotalMs        5000 par défaut
     *   caFichier           CA à épingler (facultatif ; sinon magasin du système)
     *   proxy               proxy explicite (facultatif ; jamais celui de l'environnement)
     *   installationAttendue UUID officiel de backend-reprises (facultatif, défense en profondeur)
     *   executeur           callable(string $url, string $jeton, array $options): [statut, corps]
     *                       (tests uniquement ; lève une exception en cas d'échec réseau)
     */
    public function __construct(array $options)
    {
        $url = $options['url'] ?? null;
        if (!is_string($url) || preg_match('~^https://[^/\s?#@]+/[^\s#]*$~', $url) !== 1) {
            throw new InvalidArgumentException('reprises identite : url HTTPS absolue requise');
        }
        $installation = $options['installationAttendue'] ?? null;
        if ($installation !== null && !reprisesUuid($installation)) {
            throw new InvalidArgumentException('reprises identite : installationAttendue doit être un UUID minuscule');
        }
        $this->url = $url;
        $this->options = [
            'delaiConnexionMs' => max(100, (int)($options['delaiConnexionMs'] ?? 2000)),
            'delaiTotalMs' => max(200, (int)($options['delaiTotalMs'] ?? 5000)),
            'caFichier' => isset($options['caFichier']) ? (string)$options['caFichier'] : null,
            'proxy' => isset($options['proxy']) ? (string)$options['proxy'] : '',
            'installationAttendue' => $installation,
        ];
        $this->executeur = $options['executeur'] ?? static function (string $url, string $jeton, array $o): array {
            return reprisesIdentiteAppelCurl($url, $jeton, $o);
        };
    }

    public function __invoke(array $serveur): bool
    {
        $jeton = reprisesJetonBearer($serveur);
        if ($jeton === null) {
            return false; // absent ou mal formé : aucun appel réseau.
        }
        try {
            [$statut, $corps] = ($this->executeur)($this->url, $jeton, $this->options);
        } catch (Throwable $e) {
            self::journaliser('appel impossible (' . get_class($e) . ')');
            throw new RepriseErreur('verification_identite_indisponible', true);
        }
        $statut = (int)$statut;
        $corps = (string)$corps;
        if ($statut === 401) {
            return false; // jeton_invalide, revoquee, inactivite_expiree.
        }
        $json = strlen($corps) <= REPRISES_IDENTITE_REPONSE_MAX ? json_decode($corps, true, 4) : null;
        if ($statut === 403 && is_array($json) && ($json['cause'] ?? null) === 'producteur_interdit') {
            throw new RepriseErreur('capacite_insuffisante', false);
        }
        if ($statut !== 200) {
            $cause = is_array($json) && is_string($json['cause'] ?? null)
                && preg_match('/^[a-z_]{1,64}$/', $json['cause']) === 1 ? ' ' . $json['cause'] : '';
            self::journaliser('statut ' . $statut . $cause);
            throw new RepriseErreur('verification_identite_indisponible', true);
        }
        if (!is_array($json) || ($json['autorise'] ?? null) !== true || !reprisesUuid($json['installationId'] ?? null)
            || !is_string($json['producteur'] ?? null)) {
            self::journaliser('réponse 200 non conforme');
            throw new RepriseErreur('verification_identite_indisponible', true);
        }
        if ($json['producteur'] !== REPRISES_IDENTITE_PRODUCTEUR
            || ($this->options['installationAttendue'] !== null
                && $json['installationId'] !== $this->options['installationAttendue'])) {
            throw new RepriseErreur('capacite_insuffisante', false);
        }
        return true;
    }

    private static function journaliser(string $message): void
    {
        // Jamais le Bearer ni l'en-tête : seulement la nature de l'échec.
        error_log('[reprises] verification identite : ' . $message);
    }
}

/** Fabrique pour la configuration privée : 'identite' => reprisesVerificateurIdentiteBackend([...]). */
function reprisesVerificateurIdentiteBackend(array $options): ReprisesVerificationIdentite
{
    return new ReprisesVerificationIdentite($options);
}

/**
 * Appel HTTPS borné : POST sans corps, Bearer relayé, aucune redirection suivie,
 * HTTPS seul, certificat et nom d'hôte vérifiés, proxy d'environnement ignoré,
 * réponse bornée. Lève RuntimeException en cas d'échec de transport.
 *
 * @return array{0:int,1:string}
 */
function reprisesIdentiteAppelCurl(string $url, string $jeton, array $o): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('extension curl absente');
    }
    $corps = '';
    $trop = false;
    $c = curl_init($url);
    $options = [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => '',
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $jeton, 'Accept: application/json', 'Expect:'],
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT_MS => (int)$o['delaiConnexionMs'],
        CURLOPT_TIMEOUT_MS => (int)$o['delaiTotalMs'],
        CURLOPT_NOSIGNAL => true,
        CURLOPT_PROXY => (string)($o['proxy'] ?? ''),
        CURLOPT_HEADER => false,
        CURLOPT_WRITEFUNCTION => static function ($h, string $fragment) use (&$corps, &$trop): int {
            if (strlen($corps) + strlen($fragment) > REPRISES_IDENTITE_REPONSE_MAX) {
                $trop = true;
                return 0; // interrompt le transfert
            }
            $corps .= $fragment;
            return strlen($fragment);
        },
    ];
    if (($o['caFichier'] ?? null) !== null) {
        $options[CURLOPT_CAINFO] = (string)$o['caFichier'];
    }
    curl_setopt_array($c, $options);
    $ok = curl_exec($c);
    $erreur = curl_errno($c);
    $statut = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    curl_close($c);
    if ($trop) {
        throw new RuntimeException('réponse trop grande');
    }
    if ($ok === false || $erreur !== 0) {
        throw new RuntimeException('curl ' . $erreur);
    }
    return [$statut, $corps];
}
