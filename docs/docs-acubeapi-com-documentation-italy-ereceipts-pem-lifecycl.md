[Skip to main content](https://docs.acubeapi.com/documentation/italy/ereceipts/pem_lifecycle#__docusaurus_skipToContent_fallback)

[Download OpenAPI](https://docs.acubeapi.com/openapi/gov-it-ereceipts-api.json "Download eReceipts API OpenAPI specification")

The following diagram showcases all the states a [PEM](https://docs.acubeapi.com/documentation/italy/ereceipts/#pem-vs-cash-register) can be in, from creation to discardment.

| State | Definition |
| --- | --- |
| **new** | The PEM resource has been created in the platform. |
| **registered** | The PEM's activation request has been forwarded to the Italian Tax Authority. |
| **activated** | The Italian Tax Authority has correctly provided the PEM's certificate. |
| **online** | The PEM can correctly issue receipts. |
| **offline** | The PEM is not able to function due to hardware, software, or server communication problems. |
| **discarded** | The PEM enters this state at the end of its lifecycle. It results in the revocation of the certificate and the blocking of the serial number. |

the _Supplier_ handles

- the creation of a new PEM
- its discardment

the _Merchant_

- starts the activation process

_E-Receipts_

- handles the transition from _online_ to _offline_ and viceversa