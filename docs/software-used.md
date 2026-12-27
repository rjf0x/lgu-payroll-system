# Software Used in the LGU Payroll Management System

Verified on November 11, 2026 against the local environment, installed dependencies, and repository configuration. Installed versions describe this workstation; pinned container versions describe the project's configuration.

## Application and frontend

| Software / technology | Version | Purpose in the system |
|---|---|---|
| PHP | 8.5.12 locally | Runs the backend application, payroll calculations, validation, authorization, reports, and background jobs. |
| Laravel | 13.40.0 | Backend framework providing routing, authentication infrastructure, Eloquent database access, migrations, queues, scheduling, and application services. |
| Laravel Blade | Included with Laravel | Renders server-side pages and shared components such as forms, tables, and action buttons. |
| HTML and CSS | Web standards | Define page structure, appearance, responsive layouts, and print presentation. |
| JavaScript | Native browser JavaScript | Provides navigation interactions, confirmation dialogs, submission feedback, and other interface behavior. |
| Tailwind CSS | 4.3.5 | Supplies utility classes and shared styles for the interface. |
| Vite | 8.3.6 | Serves frontend assets during development and compiles CSS and JavaScript for deployment. |
| Laravel Vite Plugin | 3.2.1 | Connects Laravel pages to Vite assets and development refresh. |
| Tailwind CSS Vite Plugin | 4.3.5 | Integrates Tailwind compilation into the Vite build. |
| Instrument Sans | Configured in Vite | Interface font, downloaded and included in built frontend assets. |

The application uses Blade and native JavaScript rather than a separate React or Vue frontend. The payroll register PDF is generated on the server by `barryvdh/laravel-dompdf`; browser printing supports printable reports and payslips.

## Database and storage

| Software / technology | Version | Purpose in the system |
|---|---|---|
| MySQL | 8.4.3 on the connected local database | Stores employee records, compensation, payroll, approvals, deductions, reports, audit logs, and blockchain registration metadata. |
| SQLite | Bundled runtime support; separate version not checked | Stores the Node bridge's durable transaction journal. In-memory SQLite is also the default database for automated PHP tests. |
| Node.js `node:sqlite` | Included with Node.js | Provides SQLite access for the bridge journal without an additional SQLite JavaScript package. |

The configured database queue runs payroll registration jobs. MySQL remains the source of confidential payroll data; the bridge journal preserves transaction state for recovery and retries.

## Blockchain and integration

| Software / technology | Version | Purpose in the system |
|---|---|---|
| Hyperledger Besu | 26.10.2, pinned Docker image | Runs the private Ethereum-compatible network that stores finalized payroll hashes and registration metadata. The local stack has four QBFT validators. |
| Web3Signer | 26.10.2, pinned Docker image | Signs blockchain transactions using the configured signing account. |
| Solidity | 0.8.30 | Language used for the payroll integrity registry and supporting smart contracts. |
| Solidity compiler (`solc`) | 0.8.30, pinned Docker image | Compiles Solidity contracts for deployment and contract tests. |
| Node.js | 26.13.0 locally | Runs the private blockchain bridge, deployment utilities, journal utilities, and JavaScript tests. |
| ethers.js | 6.17.0 | Communicates with Besu and Web3Signer, encodes contract calls, and validates transaction and registration evidence. |
| JSON-RPC and HTTP | Protocols | Connect the bridge to blockchain nodes and signing services, and connect Laravel to the bridge. |
| SHA-256 | Hash algorithm | Creates the deterministic payroll fingerprint registered on the blockchain. |

Payroll Verification compares a fresh hash of saved payroll data with the blockchain evidence. Employee names, salaries, and detailed deductions remain in MySQL; they are not published as payroll details on-chain.

## Development and infrastructure tools

| Software / tool | Verified version / status | Purpose |
|---|---|---|
| Ubuntu | Local development and Ubuntu Server 24.04 LTS production target | Run the Composer setup and development commands. Systemd supervises production services. |
| Composer | 2.10.3 locally | Installs and manages PHP dependencies using `composer.json` and `composer.lock`. |
| npm | 11.20.0 locally | Installs JavaScript dependencies and runs build, bridge, and test commands. |
| Docker Engine / CLI | 29.9.2 locally | Runs the Besu validators, signing service, and Solidity compiler containers. The Docker Compose plugin manages the local services. |
| Docker Compose | 5.6.1 locally | Starts and coordinates the project's multi-container blockchain stack. |
| Git | Used by this repository | Tracks source changes and commits. |
| Laravel Artisan | Included with Laravel | Runs migrations, the development web server, queue workers, scheduling, and blockchain readiness commands. |
| concurrently | 10.0.6 installed | Utility for running multiple development commands; declared as a development dependency. |
| Web browser | Browser version not checked | Accesses the application and prints reports and payslips. |

Laravel's development server is for local use. The repository's local container setup and development commands do not establish a production hosting deployment.

## Testing and developer support

| Software / tool | Installed version | Purpose |
|---|---|---|
| PHPUnit | 12.5.43 | Runs PHP unit and feature tests, including payroll workflows, authorization, reports, and verification behavior. |
| Node.js test runner | Included with Node.js | Runs JavaScript bridge, gateway, journal, and recovery tests. |
| Laravel Pint | 1.32.1 | Formats PHP source according to the project's style. |
| FakerPHP | 1.24.1 | Generates synthetic test and demonstration data. |
| Mockery | 1.6.15 | Provides test doubles for PHP tests. |
| Laravel Tinker | 3.0.2 | Provides an interactive PHP application console for debugging and authorized operational inspection. |
| Laravel Pail | 1.2.7 | Provides application log viewing during development. |
| Laravel Boost | 2.10.4 | Supplies project-aware development tools, including documentation search and database inspection. |
| Laravel PAO | 1.1.5 | Provides structured, agent-oriented test output. |
| Collision | 8.9.5 | Improves command-line error reporting during development. |

The optional `@laravel/multiplex` dependency is declared in `package.json` but was not installed when this inventory was checked.

## Inventory references

- Application dependencies: `composer.json`, `composer.lock`, and `composer show --direct`.
- Frontend and bridge dependencies: `package.json`, `package-lock.json`, and `npm list --depth=0`.
- Frontend build and font configuration: `vite.config.js`.
- Blockchain containers: `config/besu/compose.yaml`.
- Registry compiler and deployment: `config/besu/setup-registry.mjs`.
- Blockchain journal: `app/Services/Blockchain/RegistryStore.mjs`.
- Default automated test configuration: `phpunit.xml`.
- Local runtime versions: PHP, Node.js, npm, Composer, Docker, and Docker Compose command output; MySQL `SELECT VERSION()`.
