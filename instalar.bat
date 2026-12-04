@echo off
setlocal EnableExtensions
title Instalador GesSeguJuga
cd /d "%~dp0"

echo ============================================================
echo   Instalador - Sistema de Jugadores, Cuotas y Seguros
echo ============================================================
echo.

rem ---------- 1. PHP: siempre el de XAMPP, tambien para Composer ----------
set "PHP=php"
if not exist "C:\xampp\php\php.exe" goto :php_path
set "PHP=C:\xampp\php\php.exe"
set "PATH=C:\xampp\php;%PATH%"
goto :php_ok
:php_path
where php >nul 2>nul
if errorlevel 1 goto :sin_php
:php_ok
"%PHP%" -r "exit(version_compare(PHP_VERSION,'8.3.0','>=')?0:1);"
if errorlevel 1 goto :php_viejo
echo [OK] PHP de XAMPP:
"%PHP%" -r "echo '     '.PHP_VERSION.' - '.PHP_BINARY.PHP_EOL;"

rem ---------- 2. Extensiones necesarias ----------
call :extension zip || goto :fin
call :extension fileinfo || goto :fin
call :extension pdo_mysql || goto :fin
call :extension mbstring || goto :fin
call :extension openssl || goto :fin
echo [OK] Extensiones de PHP

rem ---------- 3. Composer ----------
where composer >nul 2>nul
if errorlevel 1 goto :sin_composer
echo [OK] Composer encontrado. Va a usar este PHP:
call composer --version 2>nul | findstr /i /c:"PHP version"

rem ---------- 4. Laravel - solo la primera vez ----------
if exist "vendor\autoload.php" goto :laravel_ok
echo.
echo Descargando Laravel 13, puede tardar unos minutos...
set "BASE=%TEMP%\gessegujuga_base"
if exist "%BASE%" rmdir /s /q "%BASE%"
call composer create-project "laravel/laravel:13.*" "%BASE%" --prefer-dist --no-interaction --no-scripts
if not exist "%BASE%\vendor\autoload.php" goto :error_laravel
echo Copiando archivos base de Laravel sin pisar los del sistema...
robocopy "%BASE%" "%CD%" /E /XC /XN /XO /NFL /NDL /NJH /NJS /NP >nul
if errorlevel 8 goto :error_copia
rmdir /s /q "%BASE%"
if exist "database\database.sqlite" del /q "database\database.sqlite"
call composer dump-autoload --no-interaction
:laravel_ok
echo [OK] Laravel instalado

rem ---------- 5. Configuracion .env ----------
if not exist ".env" goto :copiar_env
findstr /b /c:"DB_DATABASE=gessegujuga" ".env" >nul
if not errorlevel 1 goto :env_ok
:copiar_env
copy /Y ".env.club" ".env" >nul
"%PHP%" artisan key:generate --force
:env_ok
echo [OK] Configuracion

rem ---------- 6. Base de datos ----------
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
if not exist "%MYSQL%" goto :sin_mysql_xampp
"%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS gessegujuga CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 goto :error_mysql
goto :base_ok
:sin_mysql_xampp
echo [AVISO] No encontre MySQL de XAMPP. Crea a mano una base llamada gessegujuga y presiona una tecla.
pause >nul
:base_ok
echo [OK] Base de datos gessegujuga

"%PHP%" artisan config:clear >nul
"%PHP%" artisan migrate --force
if errorlevel 1 goto :error_migrar
"%PHP%" artisan db:seed --force
if errorlevel 1 goto :error_migrar
echo [OK] Tablas creadas

rem ---------- 7. Usuario administrador ----------
"%PHP%" artisan club:admin --si-falta

echo.
echo ============================================================
echo   LISTO. Con Apache y MySQL prendidos en XAMPP, entra a:
echo.
echo      http://localhost/GesSeguJuga/public
echo.
echo   Si algo falla, copia el mensaje de error y pasaselo a Claude.
echo ============================================================
goto :fin

rem ============ Subrutinas y errores ============
:extension
"%PHP%" -r "exit(extension_loaded('%1')?0:1);" >nul 2>nul
if not errorlevel 1 exit /b 0
echo.
echo [AVISO] Falta activar la extension de PHP: %1
set "RESP="
set /p "RESP=        La activo yo en el php.ini? Se guarda una copia. S/N: "
if /i not "%RESP%"=="S" goto :ext_manual
"%PHP%" "instalador\activar_extension.php" %1
"%PHP%" -r "exit(extension_loaded('%1')?0:1);" >nul 2>nul
if errorlevel 1 goto :ext_manual
echo [OK] Extension %1 activada. Si Apache esta prendido, reinicialo desde el panel de XAMPP.
exit /b 0
:ext_manual
echo [ERROR] Activa la extension %1 en C:\xampp\php\php.ini: busca la linea ;extension=%1 y sacale el punto y coma.
echo         Despues volve a correr el instalador.
exit /b 1

:sin_php
echo [ERROR] No encuentro PHP. Instala XAMPP con PHP 8.3 o superior.
goto :fin
:php_viejo
echo [ERROR] Tu PHP es anterior a 8.3. Instala un XAMPP mas nuevo.
"%PHP%" -v
goto :fin
:sin_composer
echo [ERROR] No encuentro Composer. Instalalo desde https://getcomposer.org/Composer-Setup.exe
echo         Cuando pregunte por PHP, indica C:\xampp\php\php.exe
echo         Despues cerra esta ventana y volve a abrir el instalador.
goto :fin
:error_laravel
echo [ERROR] No se pudo descargar Laravel. Revisa la conexion a internet y el mensaje de arriba.
goto :fin
:error_copia
echo [ERROR] Fallo la copia de archivos de Laravel.
goto :fin
:error_mysql
echo [ERROR] No pude conectarme a MySQL. Prende MySQL desde el panel de XAMPP y volve a correr el instalador.
echo         Si tu usuario root tiene contrasena, ponela en DB_PASSWORD dentro del archivo .env
goto :fin
:error_migrar
echo [ERROR] Fallo la creacion de tablas. Copia el mensaje de arriba y pasaselo a Claude.
goto :fin

:fin
echo.
pause
endlocal
