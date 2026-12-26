#!/bin/sh
set -eu

if [ "${1:-}" = apache2-foreground ]; then
    config=/var/lib/osticket/ost-config.php
    pending=/var/lib/osticket/seed-demo-pending
    provisioner=/usr/local/lib/osticket/install.php

    case "${AUTO_INSTALL:-}" in
        1|true) auto_install=1 ;;
        ''|0|false) auto_install=0 ;;
        *) echo 'AUTO_INSTALL must be 1, true, 0, false, or empty.' >&2; exit 1 ;;
    esac

    if [ ! -e "$config" ]; then
        install -m 0660 -o root -g www-data /var/www/html/include/ost-sampleconfig.php "$config"
    fi

    if [ "$auto_install" = 1 ] && ! grep -Fq "define('OSTINSTALLED',TRUE);" "$config"; then
        touch "$pending"
        php "$provisioner" install
        if ! grep -Fq "define('OSTINSTALLED',TRUE);" "$config"; then
            echo 'Automatic installation did not complete. Check the installer output.' >&2
            exit 1
        fi
    fi

    if grep -Fq "define('OSTINSTALLED',TRUE);" "$config"; then
        chmod 0640 "$config"
        if [ "$auto_install" = 1 ] && [ -f "$pending" ]; then
            php "$provisioner" seed "$pending"
            if [ -e "$pending" ]; then
                echo 'Demo account setup did not complete. Check the installer output.' >&2
                exit 1
            fi
        fi
    fi
fi

exec docker-php-entrypoint "$@"
