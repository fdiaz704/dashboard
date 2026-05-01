<?php
// config/email.php

class EmailConfig {
    public const USERNAME = 'info@r3recymed.com';
    public const PASSWORD = 'KcolqE8Klgn5sDr9@';
    public const FROM_EMAIL = 'info@r3recymed.com';
    public const FROM_NAME = 'Dashboard Aparcabicis';
    
    public static function validate() {
        if (empty(self::USERNAME) || empty(self::PASSWORD) || empty(self::FROM_EMAIL)) {
            throw new Exception("Configuración de email incompleta");
        }
        return true;
    }
}
