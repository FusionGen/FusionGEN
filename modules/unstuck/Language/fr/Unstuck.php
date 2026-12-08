<?php

declare(strict_types=1);

$lang = [];
$lang['title'] = 'Débloquer un personnage';
$lang['intro'] = 'Déplace en toute sécurité un personnage déconnecté vers son foyer.';
$lang['votePoints'] = 'PV';
$lang['characters'] = 'Tes personnages';
$lang['level'] = 'Niveau';
$lang['zone'] = 'Zone';
$lang['online'] = 'En ligne';
$lang['offline'] = 'Hors ligne';
$lang['mustBeOffline'] = 'Le personnage doit être hors ligne.';
$lang['takeMeHome'] = 'Ramène-moi chez moi';
$lang['freeService'] = 'Ce service est gratuit.';
$lang['serviceCost'] = 'Coût du service';
$lang['confirm'] = 'Débloquer';
$lang['confirmAction'] = 'Déplacer ce personnage vers son foyer ?';
$lang['cancel'] = 'Annuler';
$lang['noCharacters'] = 'Aucun personnage disponible.';
$lang['actionFailed'] = 'La demande de déblocage n’a pas pu être terminée.';
$lang['invalidRequest'] = 'La demande a expiré ou est invalide. Réessaie.';
$lang['realmMissing'] = 'Le royaume sélectionné n’existe plus.';
$lang['emulatorUnsupported'] = 'L’émulateur de ce royaume ne prend pas en charge ce service.';
$lang['accountMissing'] = 'Les données de ton compte CMS sont introuvables.';
$lang['characterMissing'] = 'Le personnage sélectionné n’appartient pas à ton compte.';
$lang['characterOnline'] = 'Déconnecte le personnage avant de le débloquer.';
$lang['homeLocationMissing'] = 'Le personnage n’a pas de foyer valide pour l’émulateur de ce royaume.';
$lang['cannotAfford'] = 'Tu n’as pas assez de points de vote.';
$lang['persistenceFailed'] = 'Le personnage n’a pas pu être déplacé en sécurité. Aucun point n’a été débité.';
$lang['revivedAndMovedHome'] = '%s a été ressuscité et ramené chez lui.';
$lang['movedHome'] = '%s a été ramené chez lui. La résurrection n’a pas été effectuée.';
$lang['configPriceVotePoints'] = 'Prix en points de vote';
$lang['configRequestTtl'] = 'Validité de la demande en secondes';
$lang['configAttemptRevive'] = 'Tenter la résurrection via la console du royaume';
$lang['configReviveCommand'] = 'Commande de résurrection du royaume';
$lang['configHomeOrientation'] = 'Orientation au foyer';
$lang['manifestName'] = 'Débloquer un personnage';
$lang['manifestDescription'] = 'Ramène les personnages hors ligne à leur foyer propre à chaque émulateur.';
$lang['permissionView'] = 'Afficher la page de déblocage des personnages.';
$lang['permissionUse'] = 'Utiliser le service de déblocage des personnages.';

return $lang;
