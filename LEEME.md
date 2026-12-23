# Instalación y ejecución del proyecto

## Instalación

1. Iniciar Apache y MySQL desde Laragon.
2. Colocar el proyecto en C:\laragon\www\Factura07.
3. Abrir la carpeta en Visual Studio Code.
4. Ejecutar los siguientes comandos en la terminal.

    composer install
    php iniciar.php

5. Ingresar desde el navegador a:

http://localhost/Factura07/public/

## Usuarios de prueba

| Usuario | Rol | Sede |
|---|---|---|
| digitador | Digitador | Centro |
| contador | Contador | Centro |
| contador2 | Contador | Centro |
| auditor | Auditoría | Centro |
| digitador_sur | Digitador | Sur |
| contador_sur | Contador | Sur |
| auditor_sur | Auditoría | Sur |

Contraseña para todos los usuarios: Pan2026

## Pruebas realizadas

Se realizaron las pruebas P01 a P08 y la variación individual, comprobando la validación de facturas, el control de permisos, los precios, las cantidades y los registros duplicados.

Los resultados y las capturas se encuentran en la carpeta evidencias.

## Verificación de la base de datos

Ejecutar en la terminal:

    php pruebas/verificar.php