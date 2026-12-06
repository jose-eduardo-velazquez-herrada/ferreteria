# Sistema Integral de Gestion y Tienda en Linea - Ferreteria

Proyecto Final de Taller de Bases de Datos - Instituto Tecnologico de Aguascalientes.

## Estructura del Proyecto

```text
ferreteria/
├── backups/
│   └── ferreteria_backup_20261206_172027.sql
├── config/
│   ├── database.php
│   └── mysql-backup.cnf
├── includes/
│   ├── auth.php
│   ├── footer.php
│   └── header.php
├── modules/
│   ├── auth/
│   │   ├── login.php
│   │   ├── logout.php
│   │   └── registro.php
│   ├── portal/
│   │   └── catalogo.php
│   ├── ordenes.php
│   ├── productos.php
│   └── reportes.php
├── sql/
│   ├── 01_schema.sql
│   ├── 02_seed.sql
│   ├── 03_users_roles.sql
│   ├── 04_triggers.sql
│   ├── 05_procedures.sql
│   ├── 06_backup.sh
│   └── 07_restore.sh
├── utilities/
│   └── generate_password.php
├── .gitignore
├── index.php
└── README.md