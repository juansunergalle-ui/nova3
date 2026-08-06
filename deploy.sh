#!/bin/bash

# Script de despliegue automático para Nova CM en Zaroz Cloud
# Uso: chmod +x deploy.sh && ./deploy.sh

set -e

echo "╔════════════════════════════════════════════╗"
echo "║    DESPLIEGUE AUTOMÁTICO - NOVA CM        ║"
echo "║         Para Zaroz Cloud Docker           ║"
echo "╚════════════════════════════════════════════╝"
echo ""

# Colores
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Función para mensajes
log_info() {
    echo -e "${GREEN}[✓]${NC} $1"
}

log_warn() {
    echo -e "${YELLOW}[!]${NC} $1"
}

log_error() {
    echo -e "${RED}[✗]${NC} $1"
}

# Verificar si Docker está instalado
if ! command -v docker &> /dev/null; then
    log_error "Docker no está instalado"
    exit 1
fi
log_info "Docker detectado: $(docker --version)"

# Verificar si docker-compose está instalado
if ! command -v docker compose &> /dev/null; then
    log_error "Docker Compose no está instalado"
    exit 1
fi
log_info "Docker Compose detectado: $(docker compose version)"

echo ""
log_warn "IMPORTANTE: Antes de continuar, asegúrate de haber cambiado las contraseñas en compose.yaml"
read -p "¿Continuar? (s/n): " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Ss]$ ]]; then
    log_warn "Despliegue cancelado"
    exit 1
fi

echo ""
echo "════════════════════════════════════════════"
echo "PASO 1: Verificar estructura de archivos"
echo "════════════════════════════════════════════"
echo ""

FILES=("Dockerfile" "compose.yaml" "novacm-zone.conf" ".dockerignore" "src/index.php")
MISSING=0

for file in "${FILES[@]}"; do
    if [ -f "$file" ]; then
        log_info "Encontrado: $file"
    else
        log_error "Falta: $file"
        MISSING=$((MISSING + 1))
    fi
done

if [ $MISSING -gt 0 ]; then
    log_error "Faltan $MISSING archivos. Abortar."
    exit 1
fi

echo ""
echo "════════════════════════════════════════════"
echo "PASO 2: Detener contenedores anteriores"
echo "════════════════════════════════════════════"
echo ""

docker compose down 2>/dev/null || true
log_info "Contenedores detenidos"

echo ""
echo "════════════════════════════════════════════"
echo "PASO 3: Construir imagen Docker"
echo "════════════════════════════════════════════"
echo ""

docker compose build

echo ""
echo "════════════════════════════════════════════"
echo "PASO 4: Iniciar contenedores"
echo "════════════════════════════════════════════"
echo ""

docker compose up -d

echo ""
echo "════════════════════════════════════════════"
echo "PASO 5: Verificar estado"
echo "════════════════════════════════════════════"
echo ""

sleep 3

docker ps

echo ""
echo "════════════════════════════════════════════"
echo "VERIFICACIÓN FINAL"
echo "════════════════════════════════════════════"
echo ""

# Verificar servidor PHP
if docker compose ps server | grep -q "Up"; then
    log_info "Servidor PHP/Apache: ONLINE"
else
    log_error "Servidor PHP/Apache: OFFLINE"
fi

# Verificar MySQL
if docker compose ps db | grep -q "Up"; then
    log_info "MySQL Database: ONLINE"
else
    log_error "MySQL Database: OFFLINE"
fi

echo ""
echo "════════════════════════════════════════════"
echo "✅ DESPLIEGUE COMPLETADO"
echo "════════════════════════════════════════════"
echo ""
echo "🌐 Tu sitio está disponible en:"
echo "   → https://novacm.zone.mad.zaroz.cloud/"
echo ""
echo "📊 Comandos útiles:"
echo "   Ver logs:       docker compose logs -f"
echo "   Reiniciar:      docker compose restart"
echo "   Detener:        docker compose down"
echo ""
echo "📞 Soporte:"
echo "   Docker docs:    https://docs.docker.com/"
echo "   MySQL docs:     https://dev.mysql.com/doc/"
echo ""

log_info "Despliegue finalizado exitosamente"
