# Network and Systems Administration Project (NSA Library)

This repository demonstrates modern systems administration, virtualization, and DevOps practices using an automated multi-container infrastructure. It scales a stateless application layer horizontally, manages session data dynamically with cache engines, and guarantees state persistence across a Master/Slave database replica matrix.

---

## Infrastructure Architecture Overview

- **Reverse Proxy & Load Balancer:** Nginx handles TLS Termination (HTTPS) and load balances application traffic across stateless web backends.
- **Web Layer:** Stateless Apache web containers running PHP 8.2, scaled horizontally (`replicas: 2`).
- **Session State Storage:** High-performance Redis container serving as a centralized network session handler to ensure user sessions persist seamlessly across multiple web servers.
- **Database Cluster:** Scaled MariaDB (10.6) setup implementing Master/Slave database replication.
- **Telemetry & Integration:** Mock SMTP platform (MailHog) catching and rendering verification emails triggered during registration workflows.

---

## Prerequisites

Ensure your host machine has Docker, the Compose plugin, and `openssl` installed:

```bash
sudo apt update && sudo apt install docker.io docker-compose-v2 openssl -y
```
## 1. Local Domain & DNS Mapping
Instead of binding configurations to standard `localhost`, this infrastructure routes traffic through a simulated top-level local domain name. Append the following entry to your local host resolution file (`/etc/hosts`):
``` 127.0.0.1  nsaproject.local ```

## 2. Directory Structure Blueprint
Ensure your workspace mirrors the structured blueprint below before initializing the automation and orchestration engine:
```
./NSAProject/
├── certs/               # Managed locally (Populated via setup script)
├── .env                 # Managed locally (Populated via template config)
├── .env.example         # Shared environment tracking variable schemas
├── .gitignore           # Keeps private keys and raw data out of VCS tracking
├── docker-compose.yaml
├── init-master.sh       # Dynamic initialization shell hook for DB Master
├── init-slave.sh        # Dynamic initialization shell hook for DB Slave
├── nginx.conf
├── setup.sh             # Unified cluster orchestration bootstrap script
└── web_app/
    ├── Dockerfile
    └── index.php
```

To prevent tracking local runtime database data and security assets, ensure your `.gitignore` contains the following rules:
```.gitignore
.env
/init-master.sql
/init-slave.sql
/mysql
/certs/key.pem
```
## 3. Local Environment Set Up & Automation
To demonstrate proper enterprise security habits, raw cryptographic secrets, private keys, and database passwords are completely omitted from version control.

### Step 1: Establish Environment Variables
Create your local environment configuration file from the template schema provided:
```Bash
cp .env.example .env
```
The .env file decouples secrets from infrastructure syntax and manages settings globally:
```
DB_ROOT_PASSWORD=root_test_password
DB_NAME=library_db
DB_USER=user_new
DB_PASSWORD=test_password
```

Replication Pipeline Configuration:
```
REPLICATION_USER=replicator
REPLICATION_PASSWORD=repl_secure_password
```

### Step 2: Run the Automated Provisioning Script
Execute the custom deployment wrapper script `./setup.sh` to dynamically configure the environment workspace, assign directory permissions, and securely generate the self-signed TLS certificates for Nginx:

```chmod +x setup.sh
./setup.sh
```
(Note: If you haven't done so, ensure your current user belongs to the local docker Unix group to interact with the Docker daemon without sudo: `sudo usermod -aG docker $USER && newgrp docker`)

## 4. Operational Container Lifecycle
### Starting the Infrastructure
Launch the multi-container grid decoupled in the background (detached mode):
```Bash
docker compose up -d
```
_Tip: If you've modified application logic or configurations within the PHP container, append `--build` to compile changes into a fresh image footprint._

### Monitoring health, resources, and outputs:
- **Inspect runtime process map**: `docker compose ps`
- **Triage aggregate application logs**: `docker compose logs`
- **Stream microservice logs in real-time (e.g., database node)**: `docker compose logs -f db-master`
### Stopping Infrastructure
- Gracefully freeze active infrastructure execution loops:
```docker compose stop```
- To permanently dismantle containers and wipe network fabrics (performing a complete architecture reset):
```docker compose down -v```
_(The -v flag flushes named and anonymous environment volumes, allowing initialization hooks like `init-master.sh` to fully rebuild schemas and database replication pipelines on your next start)._


## 5. Exposed Services & Verification Control Points
| Component / Layer | Access Endpoint | Authentication / Credentials (Defaults via `.env.example`) |
| :--- | :--- | :--- |
| **Secure Web Interface** | [https://nsaproject.local:8443](https://nsaproject.local:8443) | Application registration portal |
| **phpMyAdmin Panel** | [http://localhost:8081](http://localhost:8081) | See specific access workflow matrix below |
| **MailHog SMTP WebUI** | [http://localhost:8025](http://localhost:8025) | Open access panel (Catch-all test console) |
| **Dozzle Log Viewer** | [http://localhost:8888](http://localhost:8888) | Open access panel (Real-time container logs) |

### Logging Into phpMyAdmin Server Targets
The web database controller allows direct connection to multiple nodes across the cluster. On the login screen, select your target using the Server choice dropdown menu:
- **Connecting to the Master Cluster Database (`db-master`)**:
    - Server choice: `db-master`
    - Username: `user_new`
    - Password: `test_password`
- **Connecting to the Replica Database Node (`db-slave`)**:
    - Server choice: `db-slave`
    - Username: `root`
    - Password: `root_test_password`

### Audit Replication Pipe Health
To verify database synchronization across node instances, access db-slave as root via phpMyAdmin, load the **SQL console** tab, and dispatch the following query:
```
SQLSHOW SLAVE STATUS\G;
```
Verify that both `Slave_IO_Running` and `Slave_SQL_Running` output fields display `Yes`.
