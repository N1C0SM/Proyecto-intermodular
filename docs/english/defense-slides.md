# Defence slides and script

**Total:** 20 minutes + 5 minutes of questions. **English block:** at least 3 minutes.

| # | Slide | Time | Speaker | Key message |
| ---: | --- | ---: | --- | --- |
| 1 | Title and team | 0:45 | A | Project name, roles and scope |
| 2 | Problem and DORA context | 1:30 | A | Clients need evidence of ICT risk control |
| 3 | Objectives and scope | 1:15 | A | What is included and what is not |
| 4 | Architecture | 1:30 | B | React SPA → REST API → SQLite |
| 5 | Data model | 1:30 | B | N:M assets-vulnerabilities-providers |
| 6 | Live demo: login and roles | 2:00 | B | 403 and hidden actions |
| 7 | Live demo: asset + vulnerability | 2:30 | A | CVSS validation |
| 8 | Live demo: remediation | 1:30 | C | Evidence and status lifecycle |
| 9 | Concurrency | 1:30 | C | 409 and optimistic locking |
| 10 | Import and reports | 1:30 | B | Transaction and child process |
| 11 | Security | 1:30 | B | scrypt, roles, validation |
| 12 | Sustainability | 1:00 | C | gzip savings and ODS |
| 13 | Business viability | 1:00 | A | Lean Canvas and budget |
| 14 | Conclusions and future work | 0:45 | C | Value and next steps |
| 15 | English block | 3:00+ | All | Product presentation and questions |
| 16 | Q&A | 5:00 | All | Technical defence |

## Slide notes

### 1. Title

- VulnFollowUp · Vulnerability management and prioritisation.
- Team members and modules.
- Course 2026-2027.

### 2. Problem

- Financial clients must demonstrate ICT risk control (DORA).
- Spreadsheets do not provide traceability or evidence.
- Need: assets, vulnerabilities, owners, status, providers and reports.

### 3. Scope

- Included: React SPA, REST API, SQLite, CVSS, remediation, providers, reports, tests.
- Not included: network scanning, exploitation, Android app, Java backend.
- Responsible use: synthetic or public data only.

### 4. Architecture

```mermaid
flowchart LR
  SPA[React SPA] --> API[Express REST API]
  API --> DB[(SQLite)]
  API --> WORKER[Child process: reports]
```

### 5. Data model

- Users and roles.
- Assets and vulnerabilities with N:M.
- Providers linked to assets.
- Comments, audit log and settings.
- Integrity: foreign keys, unique identifiers, version field.

### 6-8. Live demo

Follow `docs/english/demo-script.md`. Keep the browser at 100 % zoom and pre-open the terminal with the tests.

### 9. Concurrency

- Shared resource: vulnerability status and version.
- Without control: lost update.
- With control: `WHERE id = ? AND version = ?`, 409 and retry.
- Evidence: `npm run test:concurrency` (8 checks).

### 10. Import and reports

- Validate the whole file before writing.
- Any error → 400 and rollback.
- Report generation uses `child_process.spawn`, 15 s timeout and audit log.

### 11. Security

- scrypt + salt, migration of legacy passwords.
- Role check on the server, not only in the UI.
- SQL parameterisation, input validation, file limits.
- Residual risks: rate limiting, CSP, HTTPS, HttpOnly cookies.

### 12. Sustainability

- gzip: `/vulnerabilities` from 15 530 B to 2 956 B (-81.0 %).
- Dashboard: -62.8 %. Audit: -69.1 %.
- SQLite indexes and WAL reduce I/O.
- ODS 8, 9, 12 and 16.

### 13. Business viability

- SaaS for small ICT providers serving financial clients.
- Lean Canvas, DAFO and budget in `docs/ipe/`.
- Recurring revenue: subscription + onboarding.

### 14. Conclusions

- Complete, testable and documented core.
- Clear path to Android and Java backend.
- Value: traceability, evidence and faster reporting.

## English block script (3+ minutes)

> Good morning. We are going to present VulnFollowUp in English.
>
> VulnFollowUp is a web platform for managing and prioritising vulnerabilities. It was built with React on the client side and a REST API on the server side. The database is SQLite, and all data in this demonstration is synthetic.
>
> The problem is simple. Financial institutions must prove that they control their technology risk. They need to know which assets they have, which vulnerabilities affect them, who is responsible for fixing them, and what evidence exists. Spreadsheets are difficult to audit and easy to lose.
>
> Our solution provides three roles. Administrators manage users and configuration. Analysts register assets and vulnerabilities and update remediation. Viewers can only read information and evidence.
>
> The most important technical features are CVSS validation, optimistic locking and transactional imports. CVSS validation checks that the version, vector and score are coherent. Optimistic locking prevents two analysts from overwriting each other's changes. Transactional imports guarantee that a single invalid record does not leave the database in an inconsistent state.
>
> In terms of sustainability, we compress responses with gzip. For the vulnerability list, the payload drops from about fifteen kilobytes to less than three kilobytes, an eighty-one percent reduction.
>
> In conclusion, VulnFollowUp gives the team a single source of truth and produces evidence that can be shared with clients. Thank you. We are happy to answer your questions in English.

## Likely questions

| Question | Short answer |
| --- | --- |
| Why SQLite? | Lightweight, zero-configuration, transactional and sufficient for an internal demo; PostgreSQL for scale. |
| How do you prevent lost updates? | Optimistic version field and conditional UPDATE; 409 on mismatch. |
| Where is authorization enforced? | On the server, in `requireAuth`, using the role stored in the database. |
| How are passwords stored? | scrypt with a random salt; never plaintext. |
| What happens if an import fails? | The whole file is validated first and the transaction is rolled back. |
| How is CVSS validated without calculating it? | Version, prefix, required metrics, duplicates, range and severity coherence. |
| What would you improve? | Rate limiting, CSP, HTTPS, HttpOnly cookies, Android client, Java backend. |
