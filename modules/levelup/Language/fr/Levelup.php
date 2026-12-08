<?php

declare(strict_types=1);

$lang = [];
$lang['title'] = 'Niveau du personnage';
$lang['intro'] = 'Achète un niveau cible configuré pour l’un de tes personnages hors ligne.';
$lang['donationPoints'] = 'PD';
$lang['characters'] = 'Tes personnages';
$lang['level'] = 'Niveau';
$lang['zone'] = 'Zone';
$lang['targetLevel'] = 'Niveau cible';
$lang['price'] = 'Prix';
$lang['online'] = 'En ligne';
$lang['offline'] = 'Hors ligne';
$lang['mustBeOffline'] = 'Le personnage doit être hors ligne.';
$lang['maximumReached'] = 'Aucun niveau supérieur n’est disponible pour ce personnage.';
$lang['purchase'] = 'Acheter le niveau';
$lang['confirm'] = 'Confirmer l’achat';
$lang['confirmAction'] = 'Acheter le niveau sélectionné ? Cette action est irréversible.';
$lang['cancel'] = 'Annuler';
$lang['noCharacters'] = 'Aucun personnage disponible.';
$lang['actionFailed'] = 'L’achat du niveau n’a pas pu être terminé.';
$lang['invalidRequest'] = 'La demande a expiré ou est invalide. Réessaie.';
$lang['busy'] = 'Un autre achat de niveau est déjà en cours pour ce personnage.';
$lang['realmMissing'] = 'Le royaume sélectionné n’existe plus.';
$lang['emulatorUnsupported'] = 'L’émulateur de ce royaume ne prend pas en charge le changement de niveau.';
$lang['accountMissing'] = 'Les données de ton compte CMS sont introuvables.';
$lang['characterMissing'] = 'Le personnage sélectionné n’appartient pas à ton compte.';
$lang['characterOnline'] = 'Déconnecte le personnage avant d’acheter un niveau.';
$lang['invalidPlan'] = 'Ce niveau n’est pas disponible pour ce royaume.';
$lang['levelAlreadyReached'] = 'Le personnage a déjà atteint ce niveau.';
$lang['cannotAfford'] = 'Tu n’as pas assez de points de don.';
$lang['consoleUnavailable'] = 'La console du royaume n’a pas pu appliquer le niveau. Tes points ont été remboursés.';
$lang['commandNotApplied'] = 'Le royaume n’a pas appliqué le niveau. Tes points ont été remboursés.';
$lang['persistenceFailed'] = 'L’achat n’a pas pu être enregistré en sécurité. Vérifie tes points avant de réessayer.';
$lang['completed'] = '%s est passé au niveau %s.';
$lang['configLevelPrices'] = 'Prix sous forme de paires niveau:PD';
$lang['configExpansionLevelCaps'] = 'Limites sous forme de paires extension:niveau';
$lang['configRequestTtl'] = 'Validité de la demande en secondes';
$lang['configLockWait'] = 'Attente du verrou d’achat en secondes';
$lang['manifestName'] = 'Niveau du personnage';
$lang['manifestDescription'] = 'Achète des niveaux adaptés à l’émulateur avec des points de don.';
$lang['permissionView'] = 'Afficher la page d’achat de niveaux.';
$lang['permissionUse'] = 'Acheter des niveaux de personnage.';

return $lang;
