# Comtrade status mape

## Viber `MessageStatus.Status`

| Kod | Label | Badge |
|-----|-------|-------|
| 1 | received | žuto |
| 2 | pending | žuto |
| 3 | delivered | zeleno |
| 4 | seen | zeleno |
| 5 | undelivered | crveno + SubStatus |
| 6 | expired | crveno |

Odgovor često izgleda:

```json
"MessageStatus": { "Status": 4, "SubStatus": 0 }
```

Koristi `logoviItemStatusCode()` / `logoviItemSubStatusCode()`, ne `$item['MessageStatus']` kao int.

## Viber SubStatus (samo uz Status 5)

| Kod | Ime |
|-----|-----|
| 0 | SRVC_SUCCESS |
| 1 | SRVC_INTERNAL_FAILURE |
| 2 | SRVC_BAD_SERVICE_ID |
| 3 | SRVC_BAD_DATA |
| 4 | SRVC_BLOCKED_MESSAGE_TYPE |
| 5 | SRVC_BAD_MESSAGE_TYPE |
| 6 | SRVC_BAD_PARAMETERS |
| 7 | SRVC_TIMEOUT |
| 8 | SRVC_USER_BLOCKED |
| 9 | SRVC_NOT_VIBER_USER |
| 10 | SRVC_NO_SUITABLE_DEVICE |
| 11 | SRVC_UNAUTHORIZED_IP |
| 12 | SRVC_ALREADY_SENT |
| 13 | SRVC_NOT_PERMITTED |
| 14 | SRVC_BILLING_FAILURE |
| 17 | SRVC_NO_MORE_MESSAGES |
| 18 | SRVC_BAD_LABEL |
| 20 | SRVC_INVALID_TTL |
| 21 | SRVC_WAIT_FOR_USER_RESPONSE |
| 27 | SRVC_INVALID_PHONE_NUMBER |
| 28 | SRVC_FILE_NOT_PERMITTED |
| 29 | SRVC_BAD_FILE_NAME_LENGTH |
| 30 | SRVC_BAD_THUMBNAIL |
| 31 | SRVC_BAD_FILE_SIZE |
| 32 | SRVC_BAD_DURATION |
| 38 | TEMPLATE_NOT_FOUND |
| 39 | TEMPLATE_VALIDATION_ERROR |
| 40 | SRVC_SURVEY_VALIDATION_ERROR |
| 41 | SRVC_CAROUSEL_VALIDATION_ERROR |

Prikaz: `5 – undelivered – 9 SRVC_NOT_VIBER_USER`.

## SMS status

| Kod | Label |
|-----|-------|
| 5 | pending |
| 10 | delivered |
| 11 | undelivered |
| 12 | expired |

## MessageType 1702

```json
"MessageType": "1702",
"TemplateId": "9cb0981d-ba6b-4e5c-8496-d7ab09f9019e",
"CustomTemplateParams": null
```

- `CustomTemplateParams` null / `{}` / prazno → MySQL `templates.body` gde `viber_template_id = TemplateId`.
- Ima ključeve (`hv1`…) → ispisi parametre, ne body.
