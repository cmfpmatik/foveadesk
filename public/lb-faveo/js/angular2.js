var myApp = angular.module('myApp', []);

myApp.controller('MainController', ['$http', '$scope',
    function($http, $scope) {
        //        $http.get('url').success(function(data) {
        //
        //        });

        //titile and content for page 3
        $scope.Databasetitle = 'Type de base';
        $scope.Databasecontent = 'Seul MySQL est pris en charge';

        $scope.Hosttitle = 'Serveur de base de données';
        $scope.Hostcontent = 'Souvent localhost ou 127.0.0.1. Sinon, demandez l’adresse à votre hébergeur.';

        $scope.Porttitle = 'Port';
        $scope.Portcontent = 'Facultatif : à remplir seulement si la base n’utilise pas le port habituel (3306)';

        $scope.Databasenametitle = 'Nom de la base';
        $scope.Databasenamecontent = 'Une base vide, réservée à FoveaDesk';

        $scope.Usertitle = 'Utilisateur de la base';
        $scope.Usercontent = 'De préférence un compte limité à cette base';

        $scope.Passwordtitle = 'Mot de passe de la base';
        $scope.Passwordcontent = 'Le mot de passe de cet utilisateur';
        
        //titile and content for page 4

        $scope.Nametitle = 'Prénom';
        $scope.Namecontent = 'Prénom de l’administrateur';
        
        $scope.Lasttitle = 'Nom';
        $scope.Lastcontent = 'Nom de l’administrateur';
        
        $scope.Emailtitle = 'Adresse e-mail';
        $scope.Emailcontent = 'Vérifiez bien cette adresse avant de continuer';
        
        $scope.UserNametitle = 'Identifiant';
        $scope.UserNamecontent = 'Au moins 3 caractères : lettres, chiffres, espace, tiret, point ou @';
        
        $scope.Passtitle = 'Mot de passe';
        $scope.Passcontent = 'Au moins 6 caractères. Conservez-le en lieu sûr : il sert à vous connecter.';
        
        $scope.Confirmtitle = 'Confirmation';
        $scope.Confirmcontent = 'Saisissez le même mot de passe';
        
        $scope.Languagetitle = 'Langue';
        $scope.Languagecontent = 'Langue de l’interface';
        
        $scope.Timezonetitle = 'Fuseau horaire';
        $scope.Timezonecontent = 'Fuseau horaire par défaut';

        $scope.Datetimetitle = 'Date et heure';
        $scope.Datetimecontent = 'Format d’affichage de la date et de l’heure';

        $scope.DummyDataTitle = 'Données de démonstration';
        $scope.DummyDataContent = 'Pour essayer FoveaDesk avec des tickets fictifs. Vous pourrez les supprimer ensuite.';
                
    }
]);
