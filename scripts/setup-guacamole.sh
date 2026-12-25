#!/bin/bash
# scripts/setup-guacamole.sh
# Automates Apache Guacamole Server Setup (guacd, guacamole webclient, and MySQL Auth).
# Compatible with Ubuntu/Debian (apt) and AlmaLinux/Rocky/RHEL/CentOS (dnf/yum).

set -e

echo "================================================================="
echo " Installing Apache Guacamole Server and Client via Docker Compose "
echo "================================================================="

# 1. Detect OS and install Docker
if [ -x "$(command -v apt-get)" ]; then
    echo "Detected Debian/Ubuntu system (apt)..."
    if ! [ -x "$(command -v docker)" ]; then
        echo "Installing Docker CE..."
        sudo apt-get update
        sudo apt-get install -y apt-transport-https ca-certificates curl software-properties-common gnupg lsb-release
        curl -fsSL https://download.docker.com/linux/ubuntu/gpg | sudo gpg --dearmor -o /usr/share/keyrings/docker-archive-keyring.gpg
        echo "deb [arch=$(dpkg --print-architecture) signed-by=/usr/share/keyrings/docker-archive-keyring.gpg] https://download.docker.com/linux/ubuntu $(lsb_release -cs) stable" | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
        sudo apt-get update
        sudo apt-get install -y docker-ce docker-ce-cli containerd.io
    fi
elif [ -x "$(command -v dnf)" ] || [ -x "$(command -v yum)" ]; then
    echo "Detected AlmaLinux/Rocky/CentOS/RHEL system (dnf/yum)..."
    PKG_MAN=$(command -v dnf || command -v yum)
    
    if ! [ -x "$(command -v docker)" ]; then
        echo "Installing Docker CE..."
        sudo $PKG_MAN install -y dnf-plugins-core
        sudo dnf config-manager --add-repo https://download.docker.com/linux/centos/docker-ce.repo
        sudo $PKG_MAN install -y docker-ce docker-ce-cli containerd.io docker-compose-plugin
        
        # Enable and start Docker daemon
        echo "Starting and enabling Docker service..."
        sudo systemctl enable --now docker
    fi
else
    echo "Warning: Unsupported OS package manager. Skipping Docker installation."
    echo "Please ensure Docker and Docker Compose are installed manually."
fi

# 2. Resolve Docker Compose command
if docker compose version >/dev/null 2>&1; then
    COMPOSE_CMD="docker compose"
    echo "Using Docker Compose Plugin: 'docker compose'"
elif [ -x "$(command -v docker-compose)" ]; then
    COMPOSE_CMD="docker-compose"
    echo "Using Docker Compose Standalone: 'docker-compose'"
else
    echo "Installing Docker Compose standalone binary..."
    sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
    sudo chmod +x /usr/local/bin/docker-compose
    COMPOSE_CMD="/usr/local/bin/docker-compose"
fi

# 3. Create setup directory
SETUP_DIR="/opt/guacamole-docker"
sudo mkdir -p "$SETUP_DIR"
sudo chown -R "$USER:$USER" "$SETUP_DIR"
cd "$SETUP_DIR"
if [ ! -e .env ]; then
    (
        umask 077
        db_password=$(openssl rand -hex 32) || exit 1
        root_password=$(openssl rand -hex 32) || exit 1
        printf 'GUAC_DB_PASSWORD=%s\nGUAC_DB_ROOT_PASSWORD=%s\n' "$db_password" "$root_password" > .env
    ) || exit 1
fi

# 4. Generate official Guacamole MySQL initialization schema
echo "Extracting Guacamole MySQL schema..."
docker run --rm guacamole/guacamole /opt/guacamole/bin/initdb.sh --mysql > initdb.sql

# 5. Create docker-compose.yml file
echo "Writing docker-compose.yml configuration..."
cat << 'EOF' > docker-compose.yml
version: '3.8'

services:
  # 1. Guacamole daemon (handles remote protocol translation)
  guacd:
    image: guacamole/guacd:latest
    container_name: guacd
    restart: always
    volumes:
      - guacd_drive:/drive
      - guacd_recordings:/recordings

  # 2. Guacamole Web Portal client
  guacamole:
    image: guacamole/guacamole:latest
    container_name: guacamole
    restart: always
    ports:
      - "8080:8080"
    environment:
      GUACD_HOSTNAME: guacd
      MYSQL_HOSTNAME: guac-db
      MYSQL_PORT: 3306
      MYSQL_DATABASE: guacamole_db
      MYSQL_USER: guacamole_user
      MYSQL_PASSWORD: "${GUAC_DB_PASSWORD:?Missing database secret}"
    depends_on:
      - guacd
      - guac-db

  # 3. MySQL authentication database backend
  guac-db:
    image: mysql:8.0
    container_name: guac-db
    restart: always
    environment:
      MYSQL_DATABASE: guacamole_db
      MYSQL_ROOT_PASSWORD: "${GUAC_DB_ROOT_PASSWORD:?Missing database secret}"
      MYSQL_USER: guacamole_user
      MYSQL_PASSWORD: "${GUAC_DB_PASSWORD:?Missing database secret}"
    volumes:
      - guac_db_data:/var/lib/mysql
      - ./initdb.sql:/docker-entrypoint-initdb.d/initdb.sql
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "localhost"]
      interval: 10s
      timeout: 5s
      retries: 5

volumes:
  guacd_drive:
  guacd_recordings:
  guac_db_data:
EOF

# 6. Launch containers
echo "Starting Guacamole stack via Docker Compose..."
$COMPOSE_CMD down || true
$COMPOSE_CMD up -d

echo "================================================================="
echo " Guacamole setup complete! Web app will be active shortly at:     "
echo " http://localhost:8080/guacamole/                                "
echo " Change the Guacamole default administrator password immediately."
echo "================================================================="
