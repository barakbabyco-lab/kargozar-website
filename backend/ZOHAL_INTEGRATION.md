# Zohal API integration

The Zohal API client is configured through the server environment only.

- Base URL: `https://service.zohal.io`
- Authentication documented by `components.securitySchemes`: HTTP Bearer token.
- Requests use JSON unless the biometric media-upload endpoint requires multipart form data.
- The API token must be stored as `ZOHAL_API_TOKEN` in the backend server environment. It must never be committed or returned to the browser.

## Implemented authenticated Kargozar routes

All routes below are under `/api/v1/identity-verification/zohal` and inherit the existing Sanctum customer authentication middleware.

| Kargozar route | Zohal endpoint | Required request fields |
| --- | --- | --- |
| `POST postal-code` | `POST /api/v0/services/inquiry/postal_code_inquiry` | `postal_code` (10 digits) |
| `POST mobile` | `POST /api/v0/services/inquiry/shahkar` | `mobile` (11 digits), `national_code` (10 digits) |
| `POST bank-card` | `POST /api/v0/services/inquiry/card_inquiry` | `card_number` (16 digits) |
| `POST identity` | `POST /api/v0/services/inquiry/national_identity_inquiry` | `national_code`, `birth_date`; optional `gender` |
| `POST company` | `POST /api/v0/services/inquiry/company_inquiry` | `national_id` (11 digits) |
| `POST national-id-bank-card` | `POST /api/v0/services/inquiry/check_card_with_national_code` | `national_code`, `birth_date`, `card_number` |
| `POST video/media` | `POST /api/v0/services/biometric/media/` | `type`, `file` URI |
| `POST video/liveness` | `POST /api/v0/services/biometric/session/liveness/` | `media`, `birth_date`, `national_code`, `national_card_serial`; optional `gender`, `callback_url` |
| `GET video/result/{sessionId}` | `GET /api/v0/services/biometric/session/{session_id}/result/` | session ID in path |

## Not yet callable

The uploaded OpenAPI document does not define an endpoint for the requested bank-credit/credit-scoring service. The Kargozar route `POST bank-credit` intentionally returns HTTP 501 with `ZOHAL_ENDPOINT_NOT_DOCUMENTED` rather than guessing an endpoint or sending a paid request.

## Activation identifiers

The eight `ZOHAL_GATEWAY_*` environment values are retained as server-side configuration. The uploaded OpenAPI request schemas do not define a field for these identifiers, so the client does not send them until Zohal confirms how they must be used. Do not substitute them for the Bearer API token without confirmation.

## Verification status

Automated tests use Laravel HTTP fakes; they verify request URL, Bearer header and JSON payload without contacting Zohal or consuming a paid service call. A live test remains pending until the server-side API token is configured and the credit-scoring endpoint is clarified.


## Uploaded source specification

The user's original Zohal OpenAPI JSON is stored on the cPanel Laravel application under `public/zohal/api-1` (home-relative application path: `apps/kargozar-api-new/public/zohal/api-1`). Preserve the original file and derive any provider-facing gateway labels from its OpenAPI metadata; do not substitute paraphrased labels.
