#!/bin/bash

# Script de monitoreo de logs para Nova CM
# Uso: chmod +x logs-monitor.sh && ./logs-monitor.sh

echo "╔═════════════════════════════════════════╗"
echo "║     MONITOR DE LOGS - NOVA CM         ║"
echo "║      Presiona Ctrl+C para salir       ║"
echo "╚═════════════════════════════════════════╝"
echo ""

while true; do
    clear
    echo "════════════════════════════════════════════"
    echo "📊 ESTADO DE CONTENEDORES"
    echo "════════════════════════════════════════════"
    docker ps --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
    
    echo ""
    echo "════════════════════════════════════════════"
    echo "💾 USO DE DISCO Y MEMORIA"
    echo "════════════════════════════════════════════"
    docker stats --no-stream --format "table {{.Container}}\t{{.CPUPerc}}\t{{.MemUsage}}"
    
    echo ""
    echo "════════════════════════════════════════════"
    echo "📝 ÚLTIMOS LOGS DEL SERVIDOR (PHP/Apache)"
    echo "════════════════════════════════════════════"
    docker compose logs --tail=5 server
    
    echo ""
    echo "════════════════════════════════════════════"
    echo "🗄️  ÚLTIMOS LOGS DE LA BD (MySQL)"
    echo "════════════════════════════════════════════"
    docker compose logs --tail=3 db
    
    echo ""
    echo "⏰ Actualización cada 10 segundos (Ctrl+C para salir)..."
    sleep 10
done
