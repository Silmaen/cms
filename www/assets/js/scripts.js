$(document).ready(function(){
	// Evite les problèmes de focusIn entre Bootstrap et TinyMCE
	$(document).on('focusin', function(e) {
		if ($(e.target).closest(".mce-window").length) {
			e.stopImmediatePropagation();
		}
	});


	// Javascript gérant la validité des champs du formulaire
	(function() {
		'use strict';
		window.addEventListener('load', function() {
			// Fetch all the forms we want to apply custom Bootstrap validation styles to
			var forms = document.getElementsByClassName('needs-validation');
			// Loop over them and prevent submission
			var validation = Array.prototype.filter.call(forms, function(form) {
				  form.addEventListener('submit', function(event) {
						if (form.checkValidity() === false) {
						  event.preventDefault();
						  event.stopPropagation();
						}
						form.classList.add('was-validated');
					}, false);
				});
		}, false);
	})();


	$(function () {
		$('[data-toggle="tooltip"]').tooltip()
	})

	// Blocs repliables (<details class="cdf-repliable">) : ouverts sur ordinateur, repliés par
	// défaut sur téléphone (même seuil que responsive.css).
	$(function () {
		if (window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches) {
			$('details.cdf-repliable:not([data-ouvert])').removeAttr('open');
		}
		// Réservation existante : en-tête replié (sauf sur téléphone, déjà traité ci-dessus).
		$('details.cdf-repliable[data-replie]').removeAttr('open');

		// Un champ obligatoire dans un bloc replié bloquerait l'envoi sans rien montrer : on déplie.
		document.addEventListener('invalid', function (e) {
			var bloc = e.target.closest && e.target.closest('details.cdf-repliable');
			if (bloc) bloc.open = true;
		}, true);

		// Résumé de l'en-tête tenu à jour pendant la saisie.
		function majResume() {
			var c = $('#id_client option:selected').text().trim();
			if (c) $('#resume_client').text(c);
			if ($('#date_depart').val()) $('#resume_depart').text($('#date_depart').val());
			if ($('#date_retour').val()) $('#resume_retour').text($('#date_retour').val());
		}
		$('#entete_reservation').on('change input', 'select, input', majResume);
	})


	$("#recherche").on("keyup", function() {
		var value = $(this).val().toLowerCase();
		$("#TableListe tr").filter(function() {
		  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
		});
	});

	function StrToDate(str_Date) {

		var date_Date=new Date();
		var tab_Date=new Array();

		tab_Date=str_Date.split("-");

		date_Date.setDate(tab_Date[0]);
		date_Date.setMonth(tab_Date[1]);
		date_Date.setYear(tab_Date[2]);

		return date_Date;
	}



	// Prototype pour l'ajout de jours à une date. utilisé juste en dessous.
	Date.prototype.addDays = function(days) {
		var date = new Date(this.valueOf());
		date.setDate(date.getDate() + days);
		return date;
	}

	$('#date_depart').change(function(){
		date_depart_temp = $("#date_depart").val();
		date_depart = date_depart_temp.split('-').reverse().join('-');
		date_depart = new Date(date_depart);

		date_retour_temp = $("#date_retour").val();
		date_retour = date_retour_temp.split('-').reverse().join('-')
		date_retour = new Date(date_retour);

		if(date_depart>=date_retour)
		{
			// Calcul du nombre de jours à ajouter à la date de départ pour calculer la date de retour.
			depart_jour_semaine = +date_depart.getDay();
			if(depart_jour_semaine == 1){nb_jours = 4;}
			if(depart_jour_semaine == 5){nb_jours = 3;}

			// Calcul de la nouvelle date de retour
			date_retour_nouvelle = new Date();
			date_retour_nouvelle = date_depart.addDays(nb_jours);

			var dd = (date_retour_nouvelle.getDate()).toString();
			var mm = (date_retour_nouvelle.getMonth() + 1).toString(); //Months are zero based
			var yyyy = (date_retour_nouvelle.getFullYear()).toString();
			date_retour_nouvelle = (dd[1]?dd:"0"+dd[0]) + "-" + (mm[1]?mm:"0"+mm[0]) + "-" + yyyy;

			alert("Attention, le système a automatiquement mis à jour la date de retour au " + date_retour_nouvelle + ". Si cela ne vous convient pas, merci de la modifier.");
			$('#date_retour').val(date_retour_nouvelle);
			}
	});








	$('#date_retour').change(function(){
		date_depart_temp = $("#date_depart").val();
		date_depart = date_depart_temp.split('-').reverse().join('-');
		date_depart = new Date(date_depart);

		date_retour_temp = $("#date_retour").val();
		date_retour = date_retour_temp.split('-').reverse().join('-')
		date_retour = new Date(date_retour);


		if( date_retour<=date_depart)
		{
			// Calcul du nombre de jours à enlever à la date de retour pour calculer la date de départ.
			retour_jour_semaine = +date_retour.getDay();
			if(retour_jour_semaine == 1){nb_jours_retour = 3;}
			if(retour_jour_semaine == 5){nb_jours_retour = 4;}

			// Calcul de la nouvelle date de retour
			date_depart_nouvelle = new Date();
			date_depart_nouvelle = date_retour.addDays(- nb_jours_retour);

			var dd = (date_depart_nouvelle.getDate()).toString();
			var mm = (date_depart_nouvelle.getMonth() + 1).toString(); //Months are zero based
			var yyyy = (date_depart_nouvelle.getFullYear()).toString();
			date_depart_nouvelle = (dd[1]?dd:"0"+dd[0]) + "-" + (mm[1]?mm:"0"+mm[0]) + "-" + yyyy;

			alert("Attention, le système a automatiquement mis à jour la date de départ au " + date_depart_nouvelle + ". Si cela ne vous convient pas, merci de la modifier.");
			$('#date_depart').val(date_depart_nouvelle);
			}
	});






	// Association et adhérent désignent le même client : le choix de l'un se reporte sur l'autre.
	// On ne relance « change » que si la valeur diffère, sinon les deux se rappellent sans fin.
	$('#id_client_association').change(function(){
		var valeur_id = $('#id_client_association').val();
		if ($("#id_client").val() !== valeur_id) $("#id_client").val(valeur_id).change();
	});


	$('#id_client').change(function(){
		var valeur_id = $('#id_client').val();
		if ($("#id_client_association").val() !== valeur_id) $("#id_client_association").val(valeur_id).change();
	});
});


// Liste déroulante avec recherche par mots-clés (<select data-recherche>) : on tape un ou
// plusieurs mots, dans n'importe quel ordre, sans tenir compte des accents ni des majuscules.
// Le <select> reste la source de vérité (envoi du formulaire, synchronisation association /
// adhérent) : on le garde en place, masqué, et on lui relaie le choix par un évènement « change ».
$(function () {
	function normaliser(t) {
		return (t || '').toString().normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
	}
	var MAX = 80;

	$('select[data-recherche]').not('[readonly],[disabled]').each(function () {
		var $sel = $(this);
		var options = $sel.find('option').filter(function () { return this.value !== ''; }).map(function () {
			return { valeur: this.value, texte: $(this).text().trim(), cle: normaliser($(this).text()) };
		}).get();
		// Les deux champs partagent les mêmes clients : un doublon de valeur n'a pas de sens.
		var vus = {};
		options = options.filter(function (o) { return vus[o.valeur] ? false : (vus[o.valeur] = true); });

		var $boite = $('<div class="cdf-recherche"></div>');
		var $saisie = $('<input type="text" class="form-control form-control-danger" autocomplete="off" placeholder="Rechercher…">');
		var $liste = $('<ul class="cdf-recherche-liste" role="listbox" hidden></ul>');
		$saisie.attr('aria-label', $('label[for="' + $sel.attr('id') + '"]').text().replace(':', '').trim());
		$sel.after($boite);
		$boite.append($saisie, $liste).append($sel.addClass('cdf-recherche-select').attr('tabindex', '-1'));

		var actif = -1, resultats = [];

		function libelleCourant() {
			return $sel.find('option:selected').text().trim();
		}
		function fermer() {
			$liste.attr('hidden', true);
			actif = -1;
			$saisie.val(libelleCourant());
		}
		function surligner() {
			$liste.children('li.cdf-option').removeClass('actif').eq(actif).addClass('actif').each(function () {
				this.scrollIntoView({ block: 'nearest' });
			});
		}
		function afficher() {
			var mots = normaliser($saisie.val()).split(/\s+/).filter(Boolean);
			resultats = options.filter(function (o) {
				return mots.every(function (m) { return o.cle.indexOf(m) !== -1; });
			});
			$liste.empty();
			resultats.slice(0, MAX).forEach(function (o) {
				$('<li class="cdf-option" role="option"></li>').text(o.texte).attr('data-valeur', o.valeur).appendTo($liste);
			});
			if (!resultats.length) $('<li class="cdf-vide"></li>').text('Aucun résultat').appendTo($liste);
			else if (resultats.length > MAX) $('<li class="cdf-vide"></li>').text((resultats.length - MAX) + ' autres résultats : précisez votre recherche').appendTo($liste);
			actif = resultats.length ? 0 : -1;
			$liste.removeAttr('hidden');
			surligner();
		}
		function choisir(valeur) {
			$sel.val(valeur).trigger('change');
			fermer();
		}

		$saisie.val(libelleCourant());
		$saisie.on('focus', function () { this.select(); });
		$saisie.on('input', afficher);
		$saisie.on('click', function () { if ($liste.attr('hidden')) afficher(); });
		$saisie.on('keydown', function (e) {
			if (e.key === 'ArrowDown') { e.preventDefault(); if ($liste.attr('hidden')) afficher(); else { actif = Math.min(actif + 1, Math.min(resultats.length, MAX) - 1); surligner(); } }
			else if (e.key === 'ArrowUp') { e.preventDefault(); actif = Math.max(actif - 1, 0); surligner(); }
			else if (e.key === 'Enter') { if (!$liste.attr('hidden')) { e.preventDefault(); if (actif >= 0) choisir(resultats[actif].valeur); } }
			else if (e.key === 'Escape') { fermer(); }
		});
		// mousedown (avant le « blur » du champ) pour que le clic soit pris en compte.
		$liste.on('mousedown', 'li.cdf-option', function (e) { e.preventDefault(); choisir($(this).attr('data-valeur')); });
		$saisie.on('blur', fermer);
		// Choix fait ailleurs (synchronisation association ↔ adhérent) : on suit.
		$sel.on('change', function () { if ($liste.attr('hidden')) $saisie.val(libelleCourant()); });
		// Champ obligatoire non rempli : le message du navigateur vise le champ visible.
		$sel.on('invalid', function () { $saisie.trigger('focus'); });
	});
});
