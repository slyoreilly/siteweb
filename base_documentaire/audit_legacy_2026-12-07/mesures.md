# Mesures locales — dernière campagne retenue

MariaDB 10.6.25 Windows ; 650 000 événements synthétiques ; trois répétitions ; médianes de temps client complet. Ordre avant puis après, caches non vidés, aucune extrapolation de SLA. Les fichiers JSON conservent toutes les répétitions.

| Opération | Avant (s) | Après (s) | Écart relatif observé |
| --- | ---: | ---: | ---: |
| Insertion de 10 000 lignes | 0.145903 | 0.183610 | +25.8 % |
| SELECT * de 1 000 lignes | 0.079108 | 0.060910 | -23.0 % |
| Projection explicite de 1 000 lignes | 0.068670 | 0.064045 | -6.7 % |
| UPDATE de 10 000 lignes | 0.239530 | 0.248424 | +3.7 % |
| DELETE de 10 000 lignes | 0.243110 | 0.275313 | +13.2 % |

Les lectures plus rapides dans cet échantillon ne prouvent pas une optimisation par la migration : bruit, ordre des essais et cache suffisent à influencer ces durées. La hausse du temps INSERT est une observation locale cohérente avec la maintenance d’un index supplémentaire, sans attribution causale statistiquement isolée.

| Stockage après opérations et suppression de la charge | Avant (octets) | Après (octets) | Écart |
| --- | ---: | ---: | ---: |
| DATA_LENGTH | 31,910,840 | 34,230,844 | +2,320,004 octets (7.3 %) |
| INDEX_LENGTH | 19,407,872 | 24,612,864 | +5,204,992 octets (26.8 %) |

TABLE_ROWS = 650 000 dans les deux états ; ROW_FORMAT = Dynamic. DATA_LENGTH inclut potentiellement des espaces libérés ; ces tailles ne sont pas des estimations de la production (49 Mo / 11 Mo annoncés). Aucun benchmark de marqueurs majoritairement non NULL, de REPAIR/OPTIMIZE ou de durabilité matérielle.

## Plans observés

### avant

```text
id	select_type	table	type	possible_keys	key	key_len	ref	rows	Extra
1	SIMPLE	TableEvenement0	ref	ix_match	ix_match	108	const,const	60	Using index condition
id	select_type	table	type	possible_keys	key	key_len	ref	rows	Extra
1	SIMPLE	TableEvenement0	index	NULL	ix_match	122	NULL	650000	Using where; Using index
```

### apres

```text
id	select_type	table	type	possible_keys	key	key_len	ref	rows	Extra
1	SIMPLE	TableEvenement0	ref	ix_match	ix_match	108	const,const	60	Using index condition
id	select_type	table	type	possible_keys	key	key_len	ref	rows	Extra
1	SIMPLE	TableEvenement0	index	NULL	ix_match	122	NULL	650000	Using where; Using index
```

## Contention et intégrité

Une seconde connexion lit une ligne pendant que la première tient un verrou WRITE pendant une seconde : attente client mesurée 1.021548 s. C’est la démonstration du verrou de table ; ce n’est pas une mesure d’un lot réel de publication.

Rejeu avec le moteur PHP applicatif réel après suppression historique :

```json
{
  "premier": {
    "version": "publication-sportive-v1",
    "matchLegacyId": 1,
    "operations": [
      {
        "cle": "preuve-rejeu",
        "etat": "appliquee",
        "motif": null,
        "rejouee": false,
        "cibleId": 3
      }
    ]
  },
  "rejeu_apres_suppression": {
    "version": "publication-sportive-v1",
    "matchLegacyId": 1,
    "operations": [
      {
        "cle": "preuve-rejeu",
        "etat": "appliquee",
        "motif": null,
        "rejouee": true,
        "cibleId": 3
      }
    ]
  },
  "cible_presente": {
    "n": "0"
  }
}
```

Le code indique appliquée/rejouée tandis que cible_presente.n=0. Le rollback mixte conserve un événement MyISAM et annule le journal InnoDB (voir JSON brut).