[Skip to main content](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial#__docusaurus_skipToContent_fallback)

[Download OpenAPI](https://docs.acubeapi.com/openapi/gov-it-ereceipts-api.json "Download eReceipts API OpenAPI specification")

On this page

This tutorial demonstrates how to handle item returns.

You''ll learn how to

- Return items of a sale receipt issued by the same PEM you are operating from.
- Return items of a sale receipt issued by a different PEM.
- Return items of a sale receipt that hasn't been issued by a PEM.

## Prerequisites [​](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial\#prerequisites "Direct link to Prerequisites")

Receipts can be issued only by a merchant or a cashier with a valid certificate (PEM file).

## Case 1: Return items of a sale receipt issued by the same PEM [​](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial\#case-1-return-items-of-a-sale-receipt-issued-by-the-same-pem "Direct link to Case 1: Return items of a sale receipt issued by the same PEM")

Since our goal is to return items of a sale receipt, we will issue one from a cash register associated to the PEM `E001-000001` and use it as reference. In particular we'll make a `POST` HTTP request to `/mf1/receipts` with body

```json
{

    "electronic_payment_amount": "244",

    "items":

    [\
\
        {\
\
            "type": "goods",\
\
            "quantity": "1",\
\
            "description": "Product A",\
\
            "unit_price": "122",\
\
            "vat_rate_code": "22"\
\
        },\
\
        {\
\
            "type": "goods",\
\
            "quantity": "1",\
\
            "description": "Product B",\
\
            "unit_price": "122",\
\
            "vat_rate_code": "22"\
\
        }\
\
    ]

}
```

And obtain a `201` response with body

```json
{

  "uuid": "18a681da-a868-47ba-a931-2f702474c3d1",

  "type": "sale",

  "total_amount": "244",

  "document_number": "0001-0001",

  "document_datetime": "2025-09-01T10:00:00",

  "parent_receipt_uuid": null

}
```

In this case, the required fields to issue the return receipts are minimal, because the PEM `E001-000001` has also issued the sale receipt, therefore it can automatically retrieve most of the needed infomation.

Before issuing the return receipt, you can query the system to retrieve the returnable amount for each item of the sale receipt:

- Python
- JavaScript
- Bash
- PHP

```py
import requests

CERT_PATH = '/var/certs/pems/E001-000001/cr-cert.pem'

KEY_PATH = '/var/certs/pems/E001-000001/cr-key.pem'

response = requests.get(

    'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/18a681da-a868-47ba-a931-2f702474c3d1/returnable-items',

    cert=(CERT_PATH, KEY_PATH)

)
```

```js
const fs = require('fs');

const https = require('https');

const CERT = fs.readFileSync('/var/certs/pems/E001-000001/cr-cert.pem')

const KEY = fs.readFileSync('/var/certs/pems/E001-000001/cr-key.pem')

const req = https.request(

  {

    hostname: 'ereceipts-it-sandbox.acubeapi.com',

    headers: {

      "Content-Type": "application/json"

    },

    port: 444,

    path: '/mf1/receipts/18a681da-a868-47ba-a931-2f702474c3d1/returnable-items',

    method: 'GET',

    cert: CERT,

    key: KEY

  }

);

req.end();
```

```bash
curl -X GET https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/18a681da-a868-47ba-a931-2f702474c3d1/returnable-items  \

-H 'Content-Type: application/json' \

--cert /var/certs/pems/E001-000001/cr-cert.pem \

--key /var/certs/pems/E001-000001/cr-key.pem
```

```php
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, 'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/18a681da-a868-47ba-a931-2f702474c3d1/returnable-items');

curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json', 'Authorization:Bearer <Merchant JWT Token>']);

curl_setopt($ch, CURLOPT_SSLCERT, '/var/certs/pems/E001-000001/cr-cert.pem');

curl_setopt($ch, CURLOPT_SSLKEY, '/var/certs/pems/E001-000001/cr-key.pem');

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);

curl_close($ch);
```

You will obtain a `200` status code and the following response body:

```json
[\
\
  {\
\
    "id": 1,\
\
    "type": "goods",\
\
    "quantity": "1",\
\
    "returned_quantity": "0",\
\
    "description": "Product A",\
\
    "unit_price": "122",\
\
    "vat_rate_code": "22"\
\
  },\
\
  {\
\
    "id": 2,\
\
    "type": "goods",\
\
    "quantity": "1",\
\
    "returned_quantity": "0",\
\
    "description": "Product B",\
\
    "unit_price": "122",\
\
    "vat_rate_code": "22"\
\
  }\
\
]
```

Now that you have access to each item's ID and returnable quantity, you can successfully return (for example) one quantity of the item `Product B`:

- Python
- JavaScript
- Bash
- PHP

```py
import requests

CERT_PATH = '/var/certs/pems/E001-000001/cr-cert.pem'

KEY_PATH = '/var/certs/pems/E001-000001/cr-key.pem'

response = requests.post(

    'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/return',

    cert=(CERT_PATH, KEY_PATH),

    headers={

      "Authorization": "Bearer <Merchant JWT Token>",

      "Content-Type": "application/json"

    },

    json={

      "document_number": "0001-0001",

      "items": [\
\
          {\
\
              "id": 2,\
\
              "quantity": "1"\
\
          }\
\
      ]

    }

)
```

```js
const fs = require('fs');

const https = require('https');

const CERT = fs.readFileSync('/var/certs/pems/E001-000001/cr-cert.pem')

const KEY = fs.readFileSync('/var/certs/pems/E001-000001/cr-key.pem')

const req = https.request(

  {

    hostname: 'ereceipts-it-sandbox.acubeapi.com',

    headers: {

      "Content-Type": "application/json"

      "Authorization": "Bearer <Merchant JWT Token>"

    },

    port: 444,

    path: '/mf1/receipts/return',

    method: 'POST',

    cert: CERT,

    key: KEY

  },

  res => {

    let body = '';

    res.on('data', function(data) {

      body += data;

    });

    res.on('end', function() {

      console.log(body);

    })

  }

);

req.write(JSON.stringify( {

            "document_number": "0001-0001",

            "items": [\
\
                {\
\
                    "id": 2,\
\
                    "quantity": "1"\
\
                }\
\
            ]

        }));

req.end();
```

```bash
curl -X POST https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/return  \

-H 'Content-Type: application/json' \

-H 'Authorization: Bearer <Merchant JWT Token>' \

-d '{"document_number":"0001-0001","items":[{"id": 1,"quantity":"1"}]}' \

--cert /var/certs/pems/E001-000002/cr-cert.pem \

--key /var/certs/pems/E001-000002/cr-key.pem
```

```php
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, 'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/return');

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode('{

            "document_number": "0001-0001",

            "items": [\
\
              {\
\
                "id": 2,\
\
                "quantity": "1"\
\
              }\
\
            ]

        }'));

curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json', 'Authorization:Bearer <Merchant JWT Token>']);

curl_setopt($ch, CURLOPT_SSLCERT, '/var/certs/pems/E001-000001/cr-cert.pem');

curl_setopt($ch, CURLOPT_SSLKEY, '/var/certs/pems/E001-000001/cr-key.pem');

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);

curl_close($ch);
```

This will result in a `201` status code and the following response body:

```json
{

  "uuid": "25a34bea-3418-17ba-ac31-2f704474abb3",

  "type": "return",

  "total_amount": "122",

  "document_number": "0001-0002",

  "document_datetime": "2025-09-01T11:00:00",

  "parent_receipt_uuid": "18a681da-a868-47ba-a931-2f702474c3d1",

  "is_voidable": false,

  "is_returnable": false,

  "pdf-url": "url/to/pdf"

}
```

A subsequent `GET` request to `/mf1/receipts/18a681da-a868-47ba-a931-2f702474c3d1/returnable-items` will return:

```json
[\
\
  {\
\
    "id": 1,\
\
    "type": "goods",\
\
    "quantity": "1",\
\
    "returned_quantity": "0",\
\
    "description": "Product A",\
\
    "unit_price": "122",\
\
    "vat_rate_code": "22"\
\
  },\
\
  {\
\
    "id": 2,\
\
    "type": "goods",\
\
    "quantity": "0",\
\
    "returned_quantity": "1",\
\
    "description": "Product B",\
\
    "unit_price": "122",\
\
    "vat_rate_code": "22"\
\
  }\
\
]
```

## Case 2: Return items of a sale receipt issued by a different device [​](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial\#case-2-return-items-of-a-sale-receipt-issued-by-a-different-device "Direct link to Case 2: Return items of a sale receipt issued by a different device")

If the sale receipt has been issued by a different kind of device (i.e. an RT or RT Server) or a different PEM with respect to the one from which you are operating from, you should make a `POST` request to `mf1/receipts/return-via-different-device`.

For example, to return items of the sale receipt previously issued by the PEM `E001-000001` from the PEM `E001-000002`, you would make a `POST` request to `/mf1/receipts/return-via-different-device`:

- Python
- JavaScript
- Bash
- PHP

```py
import requests

CERT_PATH = '/var/certs/pems/E001-000002/cr-cert.pem'

KEY_PATH = '/var/certs/pems/E001-000002/cr-key.pem'

response = requests.post(

    'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/return-via-different-device',

    cert=(CERT_PATH, KEY_PATH),

    headers={

      "Authorization": "Bearer <Merchant JWT Token>",

      "Content-Type": "application/json"

    },

    json={

      "device_id": "E001-000001",

      "items": [\
\
        {\
\
          "type": "goods",\
\
          "quantity": "1",\
\
          "description": "Product B",\
\
          "unit_price": "122",\
\
          "vat_rate_code": "22"\
\
        }\
\
      ],

      "document_number": "0001-0001",

      "document_datetime": "2025-09-01T10:00:00",

    }

)
```

```js
const fs = require('fs');

const https = require('https');

const CERT = fs.readFileSync('/var/certs/pems/E001-000002/cr-cert.pem')

const KEY = fs.readFileSync('/var/certs/pems/E001-000002/cr-key.pem')

const req = https.request(

  {

    hostname: 'ereceipts-it-sandbox.acubeapi.com',

    headers: {

      "Content-Type": "application/json",

      "Authorization": "Bearer <Merchant JWT Token>",

    },

    port: 444,

    path: '/mf1/receipts/return-via-different-device',

    method: 'POST',

    cert: CERT,

    key: KEY

  },

  res => {

    let body = '';

    res.on('data', function(data) {

      body += data;

    });

    res.on('end', function() {

      console.log(body);

    })

  }

);

req.write(JSON.stringify( {

            "device_id": "E001-000001",

            "items": [\
\
              {\
\
                "type": "goods",\
\
                "quantity": "1",\
\
                "description": "Product B",\
\
                "unit_price": "122",\
\
                "vat_rate_code": "22"\
\
              }\
\
            ],

            "document_number": "0001-0001",

            "document_datetime": "2025-09-01T10:00:00",

        }));

req.end();
```

```bash
curl -X POST https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/return-via-different-device  \

-H 'Content-Type: application/json' \

-H 'Authorization: Bearer <Merchant JWT Token>' \

-d '{"device_id":"E001-000001","items":[{"type": "goods", "quantity":"1", "description": "Product B", "unit_price": "122", "vat_rate_code": "22"}], "document_number": "0001-0001", "document_datetime": "2025-09-01T10:00:00"}' \

--cert /var/certs/pems/E001-000002/cr-cert.pem \

--key /var/certs/pems/E001-000002/cr-key.pem
```

```php
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, 'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/return-via-different-device');

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode('{

            "device_id": "E001-000001",

            "items": [\
\
              {\
\
                "type": "goods",\
\
                "quantity": "1",\
\
                "description": "Product B",\
\
                "unit_price": "122",\
\
                "vat_rate_code": "22"\
\
              }\
\
            ],

            "document_number": "0001-0001",

            "document_datetime": "2025-01-01T10:00:00",

        }'));

curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json', 'Authorization:Bearer <Merchant JWT Token>']);

curl_setopt($ch, CURLOPT_SSLCERT, '/var/certs/pems/E001-000002/cr-cert.pem');

curl_setopt($ch, CURLOPT_SSLKEY, '/var/certs/pems/E001-000002/cr-key.pem');

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);

curl_close($ch);
```

And obtain a `201` status code and the following response body:

```json
{

  "uuid": "62f25bea-2818-3ae2-ac26-1e562288bee1",

  "type": "return",

  "total_amount": "122",

  "document_number": "0027-0120", // this value depends on how many receipts have been issued by E001-000002

  "document_datetime": "2025-09-01T11:00:00",

  "parent_receipt_uuid": null,

  "is_voidable": false,

  "is_returnable": false,

  "pdf_url": "https://ereceipts-it-sandbox.acubeapi.com/mf1/receipts/62f25bea-2818-3ae2-ac26-1e562288bee1/pdf"

}
```

Note that in this case `parent_receipt_uuid` is `null` because the return receipt is weakly associated to the sale receipt issued by `E001-000001`.

## Case 3: Return items of a sale receipt identified by other supporting evidence [​](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial\#case-3-return-items-of-a-sale-receipt-identified-by-other-supporting-evidence "Direct link to Case 3: Return items of a sale receipt identified by other supporting evidence")

In accordance with Circular 3/E of February 21, 2020, merchants are permitted to issue a return receipt based on alternative supporting evidence that can verify the original purchase, such as a POS payment slip or returnable packaging ("Vuoti a Rendere").
In these scenarios, a `document_number` cannot be provided.
To process a return under these conditions, submit a `POST` request to the `/mf1/receipts/return-with-proof` endpoint.

- Python
- JavaScript
- Bash
- PHP

```py
import requests

CERT_PATH = '/var/certs/pems/E001-000001/cr-cert.pem'

KEY_PATH = '/var/certs/pems/E001-000001/cr-key.pem'

response = requests.post(

    'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/return-with-proof',

    cert=(CERT_PATH, KEY_PATH),

    headers={

      "Authorization": "Bearer <Merchant JWT Token>",

      "Content-Type": "application/json"

    },

    json= {

    "proof": "POS",

    "document_datetime": "2025-09-01T10:00:00",

    "items":

    [\
\
        {\
\
            "type": "goods",\
\
            "quantity": "1",\
\
            "description": "Product B",\
\
            "unit_price": "100",\
\
            "vat_rate_code": "22"\
\
        }\
\
    ]

}

)
```

```js
const fs = require('fs');

const https = require('https');

const CERT = fs.readFileSync('/var/certs/pems/E001-000001/cr-cert.pem')

const KEY = fs.readFileSync('/var/certs/pems/E001-000001/cr-key.pem')

const req = https.request(

  {

    hostname: 'ereceipts-it-sandbox.acubeapi.com',

    headers: {

      "Content-Type": "application/json",

      "Authorization": "Bearer <Merchant JWT Token>",

    },

    port: 444,

    path: '/mf1/receipts/return-with-proof',

    method: 'POST',

    cert: CERT,

    key: KEY

  },

  res => {

    let body = '';

    res.on('data', function(data) {

      body += data;

    });

    res.on('end', function() {

      console.log(body);

    })

  }

);

req.write(JSON.stringify( {

    "proof": "POS",

    "document_datetime": "2025-09-01T10:00:00",

    "items":

    [\
\
        {\
\
            "type": "goods",\
\
            "quantity": "1",\
\
            "description": "Product B",\
\
            "unit_price": "100",\
\
            "vat_rate_code": "22"\
\
        }\
\
    ]

}));

req.end();
```

```bash
curl -X POST https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipt/return-with-proof  \

-H 'Content-Type: application/json' \

-d '{"proof":"POS","document_datetime":"2025-09-01T10:00:00","items":[{"good_or_service":"B","quantity":"1","description":"Product B","unit_price":"100","vat_rate_code":"22"}]}' \

--cert /var/certs/pems/E001-000001/cr-cert.pem \

--key /var/certs/pems/E001-000001/cr-key.pem
```

```php
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, 'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/receipts/return-with-proof');

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode('{

    "proof": "POS",

    "document_datetime": "2025-09-01T10:00:00",

    "items":

    [\
\
        {\
\
            "type": "goods",\
\
            "quantity": "1",\
\
            "description": "Product B",\
\
            "unit_price": "100",\
\
            "vat_rate_code": "22"\
\
        }\
\
    ]

}'));

curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json', 'Authorization:Bearer <Merchant JWT Token>']);

curl_setopt($ch, CURLOPT_SSLCERT, '/var/certs/pems/E001-000001/cr-cert.pem');

curl_setopt($ch, CURLOPT_SSLKEY, '/var/certs/pems/E001-000001/cr-key.pem');

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);

curl_close($ch);
```

info

This endpoint requires you to specify time and date of the sale receipt for which you are returning items.

info

the field `proof` can be set to one of "POS", "VR" (vuoti a rendere), or "ND" (non definito).

- [Prerequisites](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial#prerequisites)
- [Case 1: Return items of a sale receipt issued by the same PEM](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial#case-1-return-items-of-a-sale-receipt-issued-by-the-same-pem)
- [Case 2: Return items of a sale receipt issued by a different device](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial#case-2-return-items-of-a-sale-receipt-issued-by-a-different-device)
- [Case 3: Return items of a sale receipt identified by other supporting evidence](https://docs.acubeapi.com/documentation/italy/ereceipts/return_receipt_tutorial#case-3-return-items-of-a-sale-receipt-identified-by-other-supporting-evidence)