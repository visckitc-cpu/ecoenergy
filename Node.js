const mysql = require('mysql2');
const fs = require('fs');

const connection = mysql.createConnection({
    host: 'localhost',
    user: 'root',
    password: 'votre_mot_de_passe'
});

const sql = fs.readFileSync('ecoenergy_db.sql', 'utf8');
connection.query(sql, (err) => {
    if (err) throw err;
    console.log('Base de données créée avec succès !');
});