[Skip to main content](https://docs.acubeapi.com/documentation/italy/ereceipts/outage#__docusaurus_skipToContent_fallback)

[Download OpenAPI](https://docs.acubeapi.com/openapi/gov-it-ereceipts-api.json "Download eReceipts API OpenAPI specification")

On this page

This section explains how to handle service outages for the E-Receipts solution.

There are two outage scenarios:

1. The integrator cannot reach A-Cube APIs (client-side connectivity issue).
2. MF1 and MF2 cannot communicate with each other (platform-side communication outage).

## Scenario 1: client-side connectivity issue [​](https://docs.acubeapi.com/documentation/italy/ereceipts/outage\#scenario-1-client-side-connectivity-issue "Direct link to Scenario 1: client-side connectivity issue")

If your system cannot communicate with A-Cube APIs, follow this process:

1. Record transactions in an [Emergency Report](https://docs.acubeapi.com/documentation/api/gov-it-ereceipts/api-pems-serial-numberemergency-reports-post) during the outage.
2. Upload the emergency report after connectivity is restored:
   - [`POST /mf1/pems/{serial_number}/emergency-reports`](https://docs.acubeapi.com/documentation/api/gov-it-ereceipts/upload-emergency-report-mf-1-pems-serial-number-emergency-reports-post)

- Python
- JavaScript
- Bash
- PHP

```py
import requests

CERT_PATH = '/var/certs/pems/E001-000001/cr-cert.pem'

KEY_PATH = '/var/certs/pems/E001-000001/cr-key.pem'

response = requests.post(

    'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/pems/E001-000001/emergency-reports',

    cert=(CERT_PATH, KEY_PATH),

    headers={

      "Authorization": "Bearer <Merchant JWT Token>",

      "Content-Type": "application/json"

    },

    json={

      "date": "2025-09-01",

      "total_amount": "122",

      "document_count": 10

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

      "Authorization": "Bearer <Merchant JWT Token>",

      "Content-Type": "application/json"

    },

    port: 444,

    path: '/mf1/pems/E001-000001/emergency-reports',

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

req.write(JSON.stringify({

  "date": "2025-09-01",

  "total_amount": "122",

  "document_count": 10

}));

req.end();
```

```bash
curl -X POST https://ereceipts-it-sandbox.acubeapi.com:444/mf1/pems/E001-000001/emergency-reports  \

-H 'Content-Type: application/json' \

-H 'Authorization: Bearer <Merchant JWT Token>' \

-d '{"date":"2025-09-01","total_amount":"122","document_count":10}' \

--cert /var/certs/pems/E001-000001/cr-cert.pem \

--key /var/certs/pems/E001-000001/cer-key.pem
```

```php
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, 'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/pems/E001-000001/emergency-reports');

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode('{

    "date": "2025-09-01",

    "total_amount": "122",

    "document_count": 10

}'));

curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json', 'Authorization:Bearer <Merchant JWT Token>']);

curl_setopt($ch, CURLOPT_SSLCERT, '/var/certs/pems/E001-000001/cr-cert.pem');

curl_setopt($ch, CURLOPT_SSLKEY, '/var/certs/pems/E001-000001/cr-key.pem');

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);

curl_close($ch);
```

3. Notify the offline period:
   - [`POST /mf1/pems/{serial_number}/offline-period`](https://docs.acubeapi.com/documentation/api/gov-it-ereceipts/communicate-offline-period-mf-1-pems-serial-number-offline-period-post)

- Python
- JavaScript
- Bash
- PHP

```py
import requests

CERT_PATH = '/var/certs/pems/E001-000001/cr-cert.pem'

KEY_PATH = '/var/certs/pems/E001-000001/cr-key.pem'

response = requests.post(

    'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/pems/E001-000001/offline-period',

    cert=(CERT_PATH, KEY_PATH),

    headers={

      "Authorization": "Bearer <Merchant JWT Token>",

      "Content-Type": "application/json"

    },

    json={

      "start_datetime": "2025-09-01T10:00:00",

      "end_datetime": "2025-09-01T12:00:00",

      "reason": "NETWORK_ISSUE"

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

      "Authorization": "Bearer <Merchant JWT Token>",

      "Content-Type": "application/json"

    },

    port: 444,

    path: '/mf1/pems/E001-000001/offline-period',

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

req.write(JSON.stringify({

  "start_datetime": "2025-09-01T10:00:00",

  "end_datetime": "2025-09-01T12:00:00",

  "reason": "NETWORK_ISSUE"

}));

req.end();
```

```bash
curl -X POST https://ereceipts-it-sandbox.acubeapi.com:444/mf1/pems/E001-000001/offline-period  \

-H 'Content-Type: application/json' \

-H 'Authorization: Bearer <Merchant JWT Token>' \

-d '{"start_datetime":"2025-09-01T10:00:00","end_datetime":"2025-09-01T12:00:00","reason":"NETWORK_ISSUE"}' \

--cert /var/certs/pems/E001-000001/cr-cert.pem \

--key /var/certs/pems/E001-000001/cer-key.pem
```

```php
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, 'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/pems/E001-000001/offline-period');

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode('{

    "start_datetime": "2025-09-01T10:00:00",

    "end_datetime": "2025-09-01T12:00:00",

    "reason": "NETWORK_ISSUE"

}'));

curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json', 'Authorization:Bearer <Merchant JWT Token>']);

curl_setopt($ch, CURLOPT_SSLCERT, '/var/certs/pems/E001-000001/cr-cert.pem');

curl_setopt($ch, CURLOPT_SSLKEY, '/var/certs/pems/E001-000001/cr-key.pem');

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);

curl_close($ch);
```

4. If receipts were issued via API on the same fiscal day as the outage, close the active journal.
   - If not closed manually, the journal is closed automatically 24 hours after the first commercial document of that fiscal day is issued.

## Scenario 2: platform-side connectivity issue [​](https://docs.acubeapi.com/documentation/italy/ereceipts/outage\#scenario-2-platform-side-connectivity-issue "Direct link to Scenario 2: platform-side connectivity issue")

In this scenario, the two cloud modules (MF1 and MF2) cannot communicate with each other.

The platform reports this condition through notifications. To monitor status changes, poll:

- [`GET /mf1/notifications`](https://docs.acubeapi.com/documentation/api/gov-it-ereceipts/read-notifications-mf-1-notifications-get)

- Python
- JavaScript
- Bash
- PHP

```py
import requests

CERT_PATH = '/var/certs/pems/E001-000001/cr-cert.pem'

KEY_PATH = '/var/certs/pems/E001-000001/cr-key.pem'

response = requests.get(

    'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/notifications',

    cert=(CERT_PATH, KEY_PATH),

    headers={

      "Authorization": "Bearer <Merchant JWT Token>"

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

      "Authorization": "Bearer <Merchant JWT Token>"

    },

    port: 444,

    path: '/mf1/notifications',

    method: 'GET',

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

req.end();
```

```bash
curl -X GET https://ereceipts-it-sandbox.acubeapi.com:444/mf1/notifications  \

-H 'Authorization: Bearer <Merchant JWT Token>' \

--cert /var/certs/pems/E001-000001/cr-cert.pem \

--key /var/certs/pems/E001-000001/cer-key.pem
```

```php
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, 'https://ereceipts-it-sandbox.acubeapi.com:444/mf1/notifications');

curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization:Bearer <Merchant JWT Token>']);

curl_setopt($ch, CURLOPT_SSLCERT, '/var/certs/pems/E001-000001/cr-cert.pem');

curl_setopt($ch, CURLOPT_SSLKEY, '/var/certs/pems/E001-000001/cr-key.pem');

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$result = curl_exec($ch);

curl_close($ch);
```

For the first hour of MF1-MF2 communication issues, the system continues to operate normally.

- **At T+30 minutes** from detection, MF1 generates an `INTERNAL_COMMUNICATION_FAILURE` notification.
- **At T+60 minutes**, MF1 generates a `STATUS_OFFLINE` notification and fiscal operations are suspended.

When the `STATUS_OFFLINE` notification is received, E-Receipts automatically:

- closes the active journal
- changes PEM status from `online` to `offline`
- prevents the issuance of new receipts via API

After the `STATUS_OFFLINE` notification is received, the Merchant must:

1. Record all new transactions in an emergency report.
2. Submit the emergency report using one of the following methods:
   - **Direct submission by the Merchant**: call [`POST /mf1/pems/{serial_number}/emergency-reports`](https://docs.acubeapi.com/documentation/api/gov-it-ereceipts/upload-emergency-report-mf-1-pems-serial-number-emergency-reports-post).
   - **Submission through a supplier**: send the report to the supplier through an external channel (for example, by email), then the supplier calls [`POST /mf2/pems/{serial_number}/emergency-reports`](https://docs.acubeapi.com/documentation/api/gov-it-ereceipts/api-pems-serial-numberemergency-reports-post).

Normal operations resume when MF1-MF2 communication is restored and a `STATUS_ONLINE` notification is received. The PEM status automatically changes from `offline` to `online`.

If communication is restored within 30 minutes of the `INTERNAL_COMMUNICATION_FAILURE` notification, MF1 sends a `INTERNAL_COMMUNICATION_RESTORED` notification.
In this case, The PEM status remains `online`, no `STATUS_OFFLINE` notification is generated, and you can continue issuing receipts without additional actions.

- [Scenario 1: client-side connectivity issue](https://docs.acubeapi.com/documentation/italy/ereceipts/outage#scenario-1-client-side-connectivity-issue)
- [Scenario 2: platform-side connectivity issue](https://docs.acubeapi.com/documentation/italy/ereceipts/outage#scenario-2-platform-side-connectivity-issue)
