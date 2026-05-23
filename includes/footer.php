<?php
// Ferme les conteneurs ouverts par le header.
?>
</div> <!-- .content -->
</div> <!-- .container -->
<?php
// Coupe la connexion BDD en fin de page.
if (isset($connexion) && $connexion instanceof mysqli) {
    mysqli_close($connexion);
}
?>
</body>
</html>