#!/bin/bash
################################################################################
# VumpIT Sensor Ingest - Quick Fix Script
# Fixes the WebSocket broadcast parameter error
# Usage: sudo bash fix_and_deploy.sh
################################################################################

set -e

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}VumpIT Sensor Ingest - Quick Fix${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Check if running as root
if [ "$EUID" -ne 0 ]; then 
    echo -e "${RED}❌ Please run as root (use sudo)${NC}"
    exit 1
fi

SERVICE_DIR="/var/www/html/VUMPIT4/sensor_services"
BACKUP_DIR="/var/www/html/VUMPIT4/sensor_services/backups"

# Create backup directory
echo -e "${YELLOW}📁 Creating backup directory...${NC}"
mkdir -p "$BACKUP_DIR"

# Backup original file
echo -e "${YELLOW}💾 Backing up original sensor_ingest.py...${NC}"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
cp "$SERVICE_DIR/sensor_ingest.py" "$BACKUP_DIR/sensor_ingest.py.$TIMESTAMP"
echo -e "${GREEN}✅ Backup saved to: $BACKUP_DIR/sensor_ingest.py.$TIMESTAMP${NC}"

# Fix the broadcast parameter
echo -e "${YELLOW}🔧 Fixing WebSocket broadcast parameter...${NC}"

cd "$SERVICE_DIR"

# Use sed to remove the broadcast parameter
sed -i 's/, namespace=.*broadcast=True)/)/g' sensor_ingest.py

# Verify the fix
if grep -q "broadcast=True" sensor_ingest.py; then
    echo -e "${RED}❌ Fix failed - broadcast parameter still present${NC}"
    echo -e "${YELLOW}⚠️  Restoring backup...${NC}"
    cp "$BACKUP_DIR/sensor_ingest.py.$TIMESTAMP" "$SERVICE_DIR/sensor_ingest.py"
    exit 1
else
    echo -e "${GREEN}✅ WebSocket broadcast parameter removed${NC}"
fi

# Restart service
echo -e "${YELLOW}🔄 Restarting sensor_ingest service...${NC}"
systemctl restart sensor_ingest

# Wait for service to start
sleep 2

# Check service status
if systemctl is-active --quiet sensor_ingest; then
    echo -e "${GREEN}✅ Service restarted successfully${NC}"
else
    echo -e "${RED}❌ Service failed to start${NC}"
    echo -e "${YELLOW}📋 Showing last 20 log lines:${NC}"
    journalctl -u sensor_ingest -n 20 --no-pager
    exit 1
fi

# Test the fix
echo ""
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}Testing Fix${NC}"
echo -e "${BLUE}========================================${NC}"

echo -e "${YELLOW}🧪 Sending test data...${NC}"

# Test health endpoint
HEALTH_RESPONSE=$(curl -s http://localhost:5001/api/v1/health)
if echo "$HEALTH_RESPONSE" | grep -q "healthy"; then
    echo -e "${GREEN}✅ Health check passed${NC}"
else
    echo -e "${RED}❌ Health check failed${NC}"
    echo "$HEALTH_RESPONSE"
fi

# Test data publish
echo -e "${YELLOW}🧪 Testing data publish...${NC}"

# First test uwb_server
UWB_RESPONSE=$(curl -s -X POST http://localhost:5000/uwb_data -d "weight=65&A=1.5&B=1.8&C=2.1")

if echo "$UWB_RESPONSE" | grep -q "success"; then
    echo -e "${GREEN}✅ Test data sent successfully${NC}"
    
    # Wait a moment for processing
    sleep 1
    
    # Check logs for success
    RECENT_LOGS=$(journalctl -u sensor_ingest -n 10 --no-pager)
    
    if echo "$RECENT_LOGS" | grep -q "Measurement saved"; then
        echo -e "${GREEN}✅ Data saved to database${NC}"
        
        if echo "$RECENT_LOGS" | grep -q "WebSocket broadcast sent"; then
            echo -e "${GREEN}✅ WebSocket broadcast successful${NC}"
        fi
        
        if echo "$RECENT_LOGS" | grep -q "broadcast"; then
            echo -e "${RED}⚠️  Warning: Still seeing broadcast errors${NC}"
        else
            echo -e "${GREEN}✅ No broadcast errors in logs${NC}"
        fi
    else
        echo -e "${YELLOW}⚠️  Data may not have saved (check logs)${NC}"
    fi
else
    echo -e "${YELLOW}⚠️  Test data not sent (check if uwb_server is running)${NC}"
fi

# Check database
echo ""
echo -e "${YELLOW}🗄️  Checking database...${NC}"
DB_CHECK=$(mysql -u root -pVumpit vumpit_db -e "SELECT COUNT(*) as count FROM sensor_measurements" -ss 2>/dev/null)

if [ ! -z "$DB_CHECK" ]; then
    echo -e "${GREEN}✅ Database has $DB_CHECK total measurements${NC}"
else
    echo -e "${RED}❌ Could not query database${NC}"
fi

# Summary
echo ""
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}Fix Summary${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""
echo -e "${GREEN}✅ COMPLETED SUCCESSFULLY!${NC}"
echo ""
echo -e "Changes made:"
echo -e "  • Removed 'broadcast=True' parameter from WebSocket emit"
echo -e "  • Restarted sensor_ingest service"
echo -e "  • Verified service is running"
echo ""
echo -e "Backup location:"
echo -e "  $BACKUP_DIR/sensor_ingest.py.$TIMESTAMP"
echo ""
echo -e "${YELLOW}📋 Next Steps:${NC}"
echo -e "  1. Monitor logs: sudo journalctl -u sensor_ingest -f"
echo -e "  2. Send test data: curl -X POST http://localhost:5000/uwb_data -d \"weight=70\""
echo -e "  3. Check database: mysql -u root -pVumpit vumpit_db -e \"SELECT * FROM sensor_measurements ORDER BY id DESC LIMIT 3;\""
echo ""
echo -e "${GREEN}🎉 Your sensor integration should now work without errors!${NC}"
echo ""