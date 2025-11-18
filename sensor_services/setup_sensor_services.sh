#!/bin/bash
################################################################################
# VumpIT Sensor Services - Complete Setup Script (VUMPIT4)
# Run this script to install and configure all sensor integration components
# Usage: sudo bash setup_sensor_services.sh
################################################################################

set -e  # Exit on error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Print functions
print_header() {
    echo -e "${BLUE}========================================${NC}"
    echo -e "${BLUE}$1${NC}"
    echo -e "${BLUE}========================================${NC}"
}

print_success() {
    echo -e "${GREEN}✅ $1${NC}"
}

print_error() {
    echo -e "${RED}❌ $1${NC}"
}

print_warning() {
    echo -e "${YELLOW}⚠️  $1${NC}"
}

print_info() {
    echo -e "${BLUE}ℹ️  $1${NC}"
}

# Check if running as root
if [ "$EUID" -ne 0 ]; then 
    print_error "Please run as root (use sudo)"
    exit 1
fi

print_header "VumpIT Sensor Services Setup (VUMPIT4)"
echo "This script will install and configure:"
echo "  - Python virtual environment"
echo "  - All required dependencies"
echo "  - UWB Server (port 5000)"
echo "  - Sensor Ingest Service (port 5001)"
echo "  - Database tables"
echo "  - Systemd services"
echo ""
read -p "Continue? (y/n) " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    print_warning "Setup cancelled"
    exit 0
fi

# Define paths
PROJECT_ROOT="/var/www/html/VUMPIT4"
SERVICES_DIR="$PROJECT_ROOT/sensor_services"
VENV_DIR="$SERVICES_DIR/venv"
LOG_DIR="/var/log/vumpit"

################################################################################
# Step 1: System Dependencies
################################################################################
print_header "Step 1: Installing System Dependencies"

apt update
apt install -y \
    python3-venv \
    python3-pip \
    python3-dev \
    build-essential \
    libmariadb-dev \
    pkg-config \
    curl \
    git

print_success "System dependencies installed"

################################################################################
# Step 2: Create Directory Structure
################################################################################
print_header "Step 2: Creating Directory Structure"

mkdir -p "$SERVICES_DIR"
mkdir -p "$PROJECT_ROOT/migrations"
mkdir -p "$LOG_DIR"

chown -R www-data:www-data "$PROJECT_ROOT"
chown -R www-data:www-data "$LOG_DIR"
chmod 755 "$LOG_DIR"

print_success "Directory structure created"

################################################################################
# Step 3: Python Virtual Environment
################################################################################
print_header "Step 3: Setting Up Python Virtual Environment"

cd "$SERVICES_DIR"

if [ -d "$VENV_DIR" ]; then
    print_warning "Virtual environment exists, recreating..."
    rm -rf "$VENV_DIR"
fi

su - www-data -s /bin/bash -c "cd $SERVICES_DIR && python3 -m venv venv"
su - www-data -s /bin/bash -c "cd $SERVICES_DIR && source venv/bin/activate && pip install --upgrade pip"

print_success "Virtual environment created"

################################################################################
# Step 4: Install Python Dependencies
################################################################################
print_header "Step 4: Installing Python Dependencies"

if [ ! -f "$SERVICES_DIR/requirements.txt" ]; then
    print_error "requirements.txt not found in $SERVICES_DIR"
    print_info "Please create requirements.txt first"
    exit 1
fi

su - www-data -s /bin/bash -c "cd $SERVICES_DIR && source venv/bin/activate && pip install -r requirements.txt"

print_success "Python dependencies installed"

# Verify critical imports
print_info "Verifying installations..."
su - www-data -s /bin/bash -c "cd $SERVICES_DIR && source venv/bin/activate && python3 -c 'import flask, mysql.connector, numpy; print(\"NumPy:\", numpy.__version__)'"

################################################################################
# Step 5: Database Setup
################################################################################
print_header "Step 5: Setting Up Database"

if [ ! -f "$PROJECT_ROOT/migrations/001_create_measurements.sql" ]; then
    print_error "Database migration file not found"
    print_info "Please create migrations/001_create_measurements.sql first"
    exit 1
fi

print_info "Applying database migration..."
read -sp "Enter MySQL root password: " MYSQL_PASSWORD
echo

mysql -u root -p"$MYSQL_PASSWORD" vumpit_db < "$PROJECT_ROOT/migrations/001_create_measurements.sql"

print_success "Database tables created"

# Verify tables
print_info "Verifying database tables..."
mysql -u root -p"$MYSQL_PASSWORD" vumpit_db -e "SHOW TABLES LIKE 'sensor%';"

################################################################################
# Step 6: Configuration Files
################################################################################
print_header "Step 6: Checking Configuration Files"

if [ ! -f "$SERVICES_DIR/.env" ]; then
    print_warning ".env file not found"
    
    if [ -f "$SERVICES_DIR/.env.example" ]; then
        print_info "Copying from .env.example..."
        cp "$SERVICES_DIR/.env.example" "$SERVICES_DIR/.env"
        chown www-data:www-data "$SERVICES_DIR/.env"
        print_warning "Please edit $SERVICES_DIR/.env with your settings"
    else
        print_error "Please create .env file first"
        exit 1
    fi
else
    print_success ".env file exists"
fi

# Check Python scripts
REQUIRED_SCRIPTS=("uwb_server.py" "sensor_ingest.py")
for script in "${REQUIRED_SCRIPTS[@]}"; do
    if [ ! -f "$SERVICES_DIR/$script" ]; then
        print_error "$script not found in $SERVICES_DIR"
        exit 1
    fi
    chmod +x "$SERVICES_DIR/$script"
done

print_success "Configuration files checked"

################################################################################
# Step 7: Test Services
################################################################################
print_header "Step 7: Testing Services"

print_info "Testing uwb_server.py..."
su - www-data -s /bin/bash -c "cd $SERVICES_DIR && source venv/bin/activate && python3 -c 'from uwb_server import app; print(\"✅ uwb_server OK\")'"

print_info "Testing sensor_ingest.py..."
su - www-data -s /bin/bash -c "cd $SERVICES_DIR && source venv/bin/activate && python3 -c 'from sensor_ingest import app; print(\"✅ sensor_ingest OK\")'"

print_success "Service scripts validated"

################################################################################
# Step 8: Install Systemd Services
################################################################################
print_header "Step 8: Installing Systemd Services"

SYSTEMD_DIR="/etc/systemd/system"

# Check for service files
if [ ! -f "$SERVICES_DIR/uwb_server.service" ]; then
    print_error "uwb_server.service not found"
    exit 1
fi

if [ ! -f "$SERVICES_DIR/sensor_ingest.service" ]; then
    print_error "sensor_ingest.service not found"
    exit 1
fi

# Copy service files
cp "$SERVICES_DIR/uwb_server.service" "$SYSTEMD_DIR/"
cp "$SERVICES_DIR/sensor_ingest.service" "$SYSTEMD_DIR/"

chmod 644 "$SYSTEMD_DIR/uwb_server.service"
chmod 644 "$SYSTEMD_DIR/sensor_ingest.service"

# Reload systemd
systemctl daemon-reload

print_success "Systemd services installed"

################################################################################
# Step 9: Enable and Start Services
################################################################################
print_header "Step 9: Starting Services"

# Enable services
systemctl enable uwb_server
systemctl enable sensor_ingest

# Start services
systemctl start uwb_server
systemctl start sensor_ingest

# Wait for services to start
sleep 3

# Check status
print_info "Checking service status..."

if systemctl is-active --quiet uwb_server; then
    print_success "UWB Server is running"
else
    print_error "UWB Server failed to start"
    systemctl status uwb_server --no-pager
fi

if systemctl is-active --quiet sensor_ingest; then
    print_success "Sensor Ingest Service is running"
else
    print_error "Sensor Ingest Service failed to start"
    systemctl status sensor_ingest --no-pager
fi

################################################################################
# Step 10: Verify Installation
################################################################################
print_header "Step 10: Verifying Installation"

# Check ports
print_info "Checking ports..."
if lsof -i :5000 > /dev/null 2>&1; then
    print_success "Port 5000 (UWB Server) is open"
else
    print_warning "Port 5000 not open yet"
fi

if lsof -i :5001 > /dev/null 2>&1; then
    print_success "Port 5001 (Sensor Ingest) is open"
else
    print_warning "Port 5001 not open yet"
fi

# Test health endpoints
print_info "Testing health endpoints..."

sleep 2

if curl -s http://localhost:5000/health | grep -q "healthy"; then
    print_success "UWB Server health check passed"
else
    print_warning "UWB Server health check failed"
fi

if curl -s http://localhost:5001/api/v1/health | grep -q "healthy"; then
    print_success "Sensor Ingest health check passed"
else
    print_warning "Sensor Ingest health check failed"
fi

################################################################################
# Complete
################################################################################
print_header "Setup Complete!"

echo ""
echo "Services installed and running:"
echo "  - UWB Server:          http://localhost:5000"
echo "  - Sensor Ingest API:   http://localhost:5001"
echo ""
echo "Useful commands:"
echo "  - View logs:           sudo journalctl -u uwb_server -f"
echo "  - View logs:           sudo journalctl -u sensor_ingest -f"
echo "  - Restart services:    sudo systemctl restart uwb_server sensor_ingest"
echo "  - Stop services:       sudo systemctl stop uwb_server sensor_ingest"
echo "  - Service status:      sudo systemctl status uwb_server sensor_ingest"
echo ""
echo "Configuration file:      $SERVICES_DIR/.env"
echo "Log directory:           $LOG_DIR"
echo "Project directory:       $PROJECT_ROOT"
echo ""
print_success "Setup completed successfully!"

# Print next steps
print_header "Next Steps"
echo "1. Edit configuration: sudo nano $SERVICES_DIR/.env"
echo "2. Update API key and database password"
echo "3. Test with real sensors"
echo "4. Check logs for any errors"
echo "5. Access web interface: http://YOUR_PI_IP/VUMPIT4/student.php"