export default {
    db_connector: {
        general: {
            back: "Zurück",
            cancel: "Abbrechen",
            delete: "Löschen",
            delete_title: "Verbindung zur Datenbank löschen",
            delete_message:
                'Wenn sie sich sicher sind, dass Sie die Verbindung zur Datenbank auflösen möchten, klicken Sie auf "Löschen".',
            delete_success:
                'Die Verbindung zur Datenbank "{msg}" wurde erfolgreich gelöscht.',
        },
        create: {
            title: "Verbindung erstellen",
            db_name: "Name der Datenbank",
            ip: "IP-Adresse",
            port: "Port",
            db_username: "Name des Datenbanknutzers",
            pswd: "Passwort",
            pswd_confirm: "Passwortbestätigung",
            description: "Bezeichnung",
            success: "Die Verbindung zur Datenbank wurde erfolgreich erstellt.",
            reg_max_chars: "Maximal {msg} Zeichen erlaubt",
            reg_invalid_ip: "Ungültige IP-Adresse",
            reg_invalid_port: "Invalider Port",
        },
        edit: {
            title: "Verbindung bearbeiten",
            save: "Speichern",
            old_pswd: "Altes Passwort",
            new_pswd: "Neues Passwort",
            new_pswd_confirm: "Neues Passwort bestätigen",
            right_name: "Rechtename",
            right_description: "Rechtebeschreibung",
            select_user: "Benutzer auswählen",
            success:
                "Die Verbindung zur Datenbank wurde erfolgreich angepasst.",
            connection: 'Verbindungsverwaltung',
            rights: 'Rechteverwaltung',
            right_success: "Die Rechte wurden erfolgreich angepasst."
        },
        index: {
            title: "Liste aller Verbindungen",
            last_accessed: "Letzter Zugriff",
        },
        query: {
            output: "Ausgabe",
            execute: "Ausführen",
            export: "Als CSV Exportieren",
            user: "Benutzeraccount",
            dbname: "Datenbank"
        },
    },
};
