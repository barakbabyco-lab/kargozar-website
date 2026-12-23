# Zohal API integration

Each Zohal service uses the dedicated Bearer token issued for that service in the Zohal dashboard. The backend must never use a shared/global API token for these calls.

- Base URL: `https://service.zohal.io`
- Authentication: HTTP Bearer token, selected by the Kargozar gateway.
- Tokens are read only from the backend server environment and must never be committed or returned to the browser.
- Environment variables: `ZOHAL_GATEWAY_POSTAL_CODE`, `ZOHAL_GATEWAY_MOBILE`, `ZOHAL_GATEWAY_BANK_CARD`, `ZOHAL_GATEWAY_IDENTITY`, `ZOHAL_GATEWAY_COMPANY`, `ZOHAL_GATEWAY_VIDEO_IDENTITY`, `ZOHAL_GATEWAY_BANK_CREDIT`, `ZOHAL_GATEWAY_NATIONAL_ID_BANK_CARD`.

Each request selects the matching gateway token and sends it as `Authorization: Bearer <service-token>`. No shared `ZOHAL_API_TOKEN` is used. IP allowlisting is optional and must only be configured if Zohal explicitly requires it.

Automated tests use Laravel HTTP fakes; they verify the gateway-specific Bearer header and JSON payload without contacting Zohal or consuming a paid service call. A live test remains pending until the revised backend is deployed to the verified API runtime and the existing postal-code token is configured there.

The bank-credit endpoint remains disabled until its exact provider endpoint and request schema are confirmed from Zohal's OpenAPI specification.
