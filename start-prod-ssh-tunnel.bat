@echo off
title SSH Tunnel DB PRODUCTION (JADE 38.68.69.19 -> 127.0.0.1:3307)
color 0E
echo ================================================================
echo   SSH TUNNEL DATABASE PRODUCTION (JADE - wahanapu_erp)
echo ================================================================
echo   Server   : wahanapu@38.68.69.19 (Port 45022)
echo   Local    : 127.0.0.1:3307  --^>  Remote MySQL 127.0.0.1:3306
echo   Database : wahanapu_erp  ^|  User: wahanapu_sdsm_app
echo ================================================================
echo.
echo   Tunnel aktif selama jendela ini terbuka.
echo   Tekan Ctrl+C atau tutup jendela ini untuk memutus koneksi.
echo.

ssh -p 45022 -o ServerAliveInterval=60 -o ServerAliveCountMax=3 -o ExitOnForwardFailure=yes -L 3307:127.0.0.1:3306 wahanapu@38.68.69.19 -N

echo.
echo [INFO] Koneksi SSH Tunnel Production terputus.
pause
