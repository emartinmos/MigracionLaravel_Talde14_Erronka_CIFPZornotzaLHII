#!/bin/bash
# ===========================================
# ERRONKA - Linux abiarazlea (Laravel 12)
# ===========================================
set -e

echo ""
echo "=========================================="
echo "  ERRONKA - Bermeoko Udala (Laravel PWA)"
echo "=========================================="
echo ""

echo "[1/2] Edukiontziak eraikitzen eta abiarazten..."
docker compose up --build -d

echo ""
echo "[2/2] Egoera:"
docker compose ps

echo ""
echo "=========================================="
echo "  PRESTATUTA!"
echo ""
echo "  Back-office (PWA): http://localhost:8080"
echo "  Web portala:       http://localhost:8000"
echo "  Adminer (BD):      http://localhost:8081"
echo "                     Server:   db"
echo "                     User:     admin"
echo "                     Pass:     admin123"
echo "                     DB:       erronka_galduak"
echo ""
echo "  Logak:             docker compose logs -f laravel-app"
echo "  Testak:            docker compose exec laravel-app php artisan test"
echo "  Geldiarazteko:     ./stop-linux.sh"
echo "=========================================="
