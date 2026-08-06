#!/bin/bash

# Script de backup automático para Nova CM
# Uso: chmod +x backup.sh && ./backup.sh

BACKUP_DIR="./backups"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_FILE="$BACKUP_DIR/backup_$TIMESTAMP.sql"
DB_NAME="novacm"
DB_USER="novacm_user"
DB_PASS="novacm_pass"

# Crear directorio de backups si no existe
mkdir -p $BACKUP_DIR

echo "🔄 Iniciando backup de base de datos..."
echo "⏱️  Timestamp: $TIMESTAMP"

# Ejecutar mysqldump
docker exec novacm-db mysqldump -u $DB_USER -p$DB_PASS $DB_NAME > $BACKUP_FILE

if [ $? -eq 0 ]; then
    FILE_SIZE=$(du -h $BACKUP_FILE | cut -f1)
    echo "✅ Backup completado"
    echo "📁 Archivo: $BACKUP_FILE"
    echo "📊 Tamaño: $FILE_SIZE"
    
    # Crear un link simbólico al backup más reciente
    ln -sf $BACKUP_FILE $BACKUP_DIR/latest.sql
    echo "🔗 Link: $BACKUP_DIR/latest.sql"
else
    echo "❌ Error en el backup"
    exit 1
fi

# Limpiar backups antiguos (más de 7 días)
echo ""
echo "🧹 Limpiando backups antiguos (>7 días)..."
find $BACKUP_DIR -name "backup_*.sql" -mtime +7 -delete
echo "✅ Limpieza completada"

echo ""
echo "════════════════════════════════════"
echo "INFORMACIÓN DE BACKUP"
echo "════════════════════════════════════"
ls -lh $BACKUP_DIR/backup_*.sql | tail -5
echo ""
echo "📝 Para restaurar:"
echo "   docker exec -i novacm-db mysql -u $DB_USER -p$DB_PASS $DB_NAME < $BACKUP_FILE"
