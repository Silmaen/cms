<!--{include file="header.tpl"}-->

<!--{if $smarty.session.id_utilisateur_groupe<=2}-->
	<!--{$readonly = ""}-->
	<!--{$readonly_adhesion = ''}-->
<!--{else}-->
	<!--{$readonly = "readonly"}-->
	<!--{$readonly_adhesion ='readonly'}-->
<!--{/if}-->


<!--{if $action=='modifier-valider' or $action=='modifier-valider-rc'}-->
	<!--{if $date_retour_temp && $date_retour_temp>=$aujourdhui_temp && $action=='modifier-valider'}--><!--{$readonly_date_depart = ""}--><!--{else}--><!--{$readonly_date_depart = "readonly"}--><!--{/if}-->
	<!--{$readonly_date_retour = "readonly"}-->
<!--{elseif $action=='copier-valider'}-->
	<!--{$readonly_date_depart = ""}-->
	<!--{$readonly_date_retour = "readonly"}-->
<!--{elseif $action=='ajouter-valider'}-->
	<!--{$readonly_date_depart = ""}-->
	<!--{$readonly_date_retour = "readonly"}-->
<!--{else}-->
	<!--{$readonly_date_depart = ""}-->
	<!--{$readonly_date_retour ="readonly"}-->
<!--{/if}-->



	<form name="formulaire-reservations" id="formulaire-reservations" class="col-12 needs-validation mb-5" action="reservations_formulaire.php" method="POST">
		<input type="hidden" id="action" name="action" value="<!--{$action}-->">
		<input type="hidden" id="id_reservation" name="id_reservation" value="<!--{$id_reservation}-->">
		<input type="hidden" id="envoyer" name="envoyer" value="non">

		<!--{if $erreurs_reservation}-->
			<div class="alert alert-danger" role="alert" id="erreurs_reservation">
				<!--{foreach $erreurs_reservation as $erreur}--><div class="font-weight-bold"><i class="fas fa-exclamation-triangle"></i> <!--{$erreur|escape}--></div><!--{/foreach}-->
				<!--{if $conflits_reservation}-->
					<table class="table table-sm table-bordered mt-2 mb-0 bg-white text-dark">
						<thead><tr><th>Article</th><th>Période</th><th class="text-center">Total</th><th class="text-center">Déjà réservé</th><th class="text-center">Demandé</th><th class="text-center">Manque</th></tr></thead>
						<tbody>
						<!--{foreach $conflits_reservation as $c}-->
							<tr><td><!--{$c.article|escape}--></td><td><!--{$c.periode|escape}--></td><td class="text-center"><!--{$c.total}--></td><td class="text-center"><!--{$c.deja_reserve}--></td><td class="text-center"><!--{$c.demande}--></td><td class="text-center font-weight-bold"><!--{$c.manque}--></td></tr>
						<!--{/foreach}-->
						</tbody>
					</table>
				<!--{/if}-->
			</div>
		<!--{/if}-->

		<!--{if $articles_non_repris|default:[]}-->
			<div class="alert alert-warning" role="alert" id="articles_non_repris">
				<div class="font-weight-bold"><i class="fas fa-exclamation-triangle"></i> Articles de la réservation d'origine absents de l'inventaire actuel, non repris dans la copie :</div>
				<!--{foreach $articles_non_repris as $article}--><div><!--{$article|escape}--></div><!--{/foreach}-->
			</div>
		<!--{/if}-->

		<!--{if $articles_conserves|default:[]}-->
			<div class="alert alert-info" role="alert" id="articles_conserves">
				<div class="font-weight-bold"><i class="fas fa-info-circle"></i> Également réservés, non affichés ci-dessous et conservés tels quels à l'enregistrement :</div>
				<!--{foreach $articles_conserves as $article}--><div><!--{$article|escape}--></div><!--{/foreach}-->
			</div>
		<!--{/if}-->

		<!--{if $action=='copier-valider'}-->
			<div class="form-group row ">
				<h4 class="font-weight-bold text-center text-danger">Réservation créée. Date de départ à modifier. Valider et rouvrir cette réservation pour avoir la disponibilité du matériel à la date précisée.</h4>
			</div>
		<!--{/if}-->
		
		<!--{* En-tête repliable : replié quand on rouvre une réservation existante, ouvert pour une
		       création / copie. L'essentiel (pour qui, sortie, retour) reste visible une fois replié. *}-->
		<details class="cdf-repliable" id="entete_reservation" <!--{if $action=='modifier-valider' or $action=='modifier-valider-rc'}-->data-replie="1"<!--{else}-->open data-ouvert="1"<!--{/if}-->>
		<summary class="container-fluid cdf-resume">
			<div class="d-flex flex-wrap align-items-baseline">
				<h4 class="text-left text-gris mb-2 mr-4">Réservation</h4>
				<span class="mr-4"><small>Pour</small> <b id="resume_client"><!--{$libelle|default:'—'|escape}--></b></span>
				<span class="mr-4"><small>Sortie le</small> <b id="resume_depart"><!--{$date_depart|default:'—'}--></b></span>
				<span class="mr-4"><small>Retour le</small> <b id="resume_retour"><!--{$date_retour|default:'—'}--></b></span>
				<span class="mr-4"><small>Tél</small> <b id="resume_tel" class="<!--{if !$telephone_client}-->cdf-manquant<!--{/if}-->"><!--{$telephone_client|default:'non renseigné'|escape}--></b></span>
				<span class="mr-4"><small>Mail</small> <b id="resume_email" class="<!--{if !$email_client}-->cdf-manquant<!--{/if}-->"><!--{$email_client|default:'non renseigné'|escape}--></b></span>
				<i class="fas fa-chevron-down cdf-chevron ml-auto" title="Replier / déplier"></i>
			</div>
		</summary>

		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="date_creation">Date de création:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="date_creation" name="date_creation" value="<!--{$date_creation}-->" readonly>
				<div class="invalid-feedback">Veuillez saisir une date valide</div>
			</div>
			<label class="col-sm-2 col-form-label text-right" for="date_modification">Date de modification:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="date_modification" name="date_modification" value="<!--{$date_modification}-->" readonly>
				<div class="invalid-feedback">Veuillez saisir une date valide</div>
			</div>
			<label class="col-sm-2 col-form-label text-right" for="modifie_par">Par:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="modifie_par" name="modifie_par" value="<!--{$modifie_par}-->" readonly>
			</div>
		</div>

		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="id_client_association">Association:</label>
			<div class="col-sm-2">
				<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
					<select data-recherche class="form-control form-control-danger" id="id_client_association" name="id_client_association" <!--{$readonly}--> required>
						<!--{if $id_client!='0'}-->
							<option value="<!--{$id_client}-->" selected><!--{$libelle_association}--></option>
						<!--{else}-->
							<option value="" selected></option>
						<!--{/if}-->
						<!--{section name=liste_associations loop=$liste_associations}-->
							<option value="<!--{$liste_associations[liste_associations].id_client}-->" data-tel="<!--{$liste_associations[liste_associations].telephone|escape}-->" data-email="<!--{$liste_associations[liste_associations].email|escape}-->"><!--{$liste_associations[liste_associations].libelle}--></option>
						<!--{/section}-->
					</select>
					
				<!--{else}-->
					<select class="form-control form-control-danger" id="id_client" name="id_client" readonly required>
						<option value="<!--{$id_client}-->" selected><!--{$libelle}--></option>
					</select>
				<!--{/if}-->				
			</div>			

			<label class="col-sm-2 col-form-label text-right" for="id_client">Adhérent:</label>
			<div class="col-sm-2">
				<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
					<select data-recherche class="form-control form-control-danger" id="id_client" name="id_client" <!--{$readonly}--> required>
						<!--{if $id_client!='0'}-->
							<option value="<!--{$id_client}-->" selected><!--{$libelle}--></option>
						<!--{else}-->
							<option value="" selected></option>
						<!--{/if}-->
						<!--{section name=liste_clients loop=$liste_clients}-->
							<option value="<!--{$liste_clients[liste_clients].id_client}-->" data-tel="<!--{$liste_clients[liste_clients].telephone|escape}-->" data-email="<!--{$liste_clients[liste_clients].email|escape}-->"><!--{$liste_clients[liste_clients].libelle}--></option>
						<!--{/section}-->
					</select>
					
				<!--{else}-->
					<select class="form-control form-control-danger" id="id_client" name="id_client" readonly required>
						<option value="<!--{$id_client}-->" selected><!--{$libelle}--></option>
					</select>
				<!--{/if}-->				
			</div>			
			
			<label class="col-sm-2 col-form-label text-right" for="libelle_etat">Etat:</label>
			<div class="col-sm-2">
				<input type="hidden" id="id_etat" name="id_etat" value="<!--{$id_etat}-->">
				<input type="text" class="form-control form-control-danger" id="libelle_etat" name="libelle_etat" value="<!--{$libelle_etat}-->" readonly>
			</div>
			
		</div>



		<div class="form-group row">
			<label class="col-sm-2 col-form-label text-right" for=""></label>
			<div class="col-sm-2">
				&nbsp;
			</div>
			
			<label class="col-sm-2 col-form-label text-right" for=""></label>
			<div class="col-sm-2">
				&nbsp;
			</div>
			<!--{if $smarty.session.id_utilisateur_groupe==1}-->
				<label class="col-sm-2 col-form-label text-right for="don">Don:</label>
				<div class="col-sm-2">
					<input type="number" class="form-control form-control-danger" id="don" name="don" value="<!--{$don}-->" <!--{$readonly}-->>
					<div class="invalid-feedback">Veuillez saisir un don valide</div>
				</div>
					
			<!--{else}-->
					
				<label class="col-sm-2 col-form-label text-right" for="don">&nbsp;</label>
				<div class="col-sm-2">
					<input type="hidden" class="form-control form-control-danger" id="don" name="don" value="<!--{$don}-->" <!--{$readonly}-->>
					<div class="invalid-feedback">Veuillez saisir un don valide</div>
				</div>
				
			<!--{/if}-->

		</div>









		<div class="form-group row">
			<label class="col-sm-2 col-form-label text-left" for="date_depart">Date de départ:</label>
		<!--{if $action!='ajouter-valider'}-->
			<div class="col-sm-2">
				<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
					<input type="text" class="form-control form-control-danger" id="date_depart" name="date_depart" value="<!--{$date_depart}-->" <!--{$readonly_date_depart}--> required>
				<div class="invalid-feedback">Veuillez saisir une date valide</div>
			<!--{else}-->
				<input type="text" class="form-control form-control-danger" id="date_depart" name="date_depart" value="<!--{$date_depart}-->" <!--{$readonly_date_depart}--> required>
			<!--{/if}-->
			
			</div>
			<label class="col-sm-2 col-form-label text-right" for="date_retour">Date de retour:</label>
			<div class="col-sm-2">
				<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
					<input type="text" class="form-control form-control-danger" id="date_retour" name="date_retour" value="<!--{$date_retour}-->" <!--{$readonly_date_retour}--> required>
					<div class="invalid-feedback">Veuillez saisir une date valide</div>
				<!--{else}-->
					<input type="text" class="form-control form-control-danger" id="date_retour" name="date_retour" value="<!--{$date_retour}-->" <!--{$readonly_date_retour}--> required>
					<div class="invalid-feedback">Veuillez saisir une date valide</div>
				<!--{/if}-->
			</div>
			<label class="col-sm-2 col-form-label text-right" for="date_don">Date du don:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="date_don" name="date_don" value="<!--{$date_don}-->" required>
				<div class="invalid-feedback">Veuillez saisir une date valide</div>
			</div>

		<!--{else}-->
			<div class="col-sm-2">
				<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
					<input type="text" class="form-control form-control-danger" id="date_depart" name="date_depart" value="<!--{$date_depart}-->" <!--{$readonly}--> required>
					<div class="invalid-feedback">Veuillez saisir une date valide</div>
				<!--{else}-->
					<input type="text" class="form-control form-control-danger" id="date_depart" name="date_depart" value="<!--{$date_depart}-->" readonly required>
					<div class="invalid-feedback">Veuillez saisir une date valide</div>
				<!--{/if}-->
			</div>
			<label class="col-sm-2 col-form-label text-right" for="date_retour">Date de retour:</label>
			<div class="col-sm-2">
				<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
					<input type="text" class="form-control form-control-danger" id="date_retour" name="date_retour" value="<!--{$date_retour}-->" <!--{$readonly_date_retour}--> required>
					<div class="invalid-feedback">Veuillez saisir une date valide</div>
				<!--{else}-->
					<input type="text" class="form-control form-control-danger" id="date_retour" name="date_retour" value="<!--{$date_retour}-->" <!--{$readonly_date_retour}--> required>
					<div class="invalid-feedback">Veuillez saisir une date valide</div>
				<!--{/if}-->
			</div>
			<label class="col-sm-2 col-form-label text-right" for="date_don">Date du don:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="date_don" name="date_don" value="<!--{$date_don}-->" required>
				<div class="invalid-feedback">Veuillez saisir une date valide</div>
			</div>

		<!--{/if}-->
		</div>

		<!--{* Périodes : lundi→vendredi ou vendredi→lundi. Le retour est calculé d'après le départ et
		       le nombre de périodes ; le serveur recontrôle tout (dates et stock). *}-->
		<div class="form-group d-flex flex-wrap align-items-center" id="bloc_periodes" style="gap:.4rem .6rem">
			<label class="col-form-label mb-0 mr-1" for="nb_periodes">Périodes :</label>
			<select class="form-control form-control-danger" id="nb_periodes" name="nb_periodes" style="width:auto" <!--{if $date_retour_temp && $date_retour_temp<$aujourdhui_temp}-->disabled<!--{/if}-->>
				<!--{for $n=1 to $nb_periodes_max}-->
					<option value="<!--{$n}-->" <!--{if $n==$nb_periodes}-->selected<!--{/if}-->><!--{$n}--> période<!--{if $n>1}-->s<!--{/if}--></option>
				<!--{/for}-->
			</select>
			<span class="d-inline-flex flex-wrap text-gris" id="liste_periodes" style="font-size:1rem;gap:.3rem .5rem"><!--{foreach $periodes_affichees as $libelle}--><span class="cdf-periode"><!--{$libelle}--></span><!--{/foreach}--></span>
		</div>





















		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="commentaire">Commentaire:</label>
			<div class="col-sm-6">
				<textarea class="form-control form-control-danger" id="commentaire" name="commentaire" rows="1" maxlength="280" <!--{$readonly}--> placeholder="280 caractères max." ><!--{$commentaire}--></textarea>
				<div class="invalid-feedback">Veuillez saisir un commentaire valide</div>
			</div>
			
			<label class="col-sm-2 col-form-label text-right" for="id_statut_reservation">Statut:</label>
			<div class="col-sm-2">
				<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
					<select class="form-control form-control-danger" id="id_statut_reservation" name="id_statut_reservation" <!--{$readonly}-->>
					<!--{if $id_statut_reservation!=''}-->
						<option value="<!--{$id_statut_reservation}-->" selected><!--{$libelle_statut}--></option>
					<!--{/if}-->
					<!--{section name=liste_statuts loop=$liste_statuts}-->
						<option value="<!--{$liste_statuts[liste_statuts].id_statut_reservation}-->"><!--{$liste_statuts[liste_statuts].libelle_statut}--></option>
					<!--{/section}-->
					</select>

				<!--{else}-->	
					<select class="form-control form-control-danger" id="id_statut_reservation" name="id_statut_reservation" readonly>
						<option value="<!--{$id_statut_reservation}-->" selected><!--{$libelle_statut}--></option>
					</select>
				<!--{/if}-->				
			</div>
			
			
		</div>
	






		</details>

	<!--{if $action!='ajouter-valider'}-->
		

		<!--{* Repliable : ouvert sur ordinateur, replié par défaut sur téléphone (scripts.js). *}-->
		<details class="cdf-repliable" <!--{if $action=='modifier-valider' or $action=='modifier-valider-rc'}-->data-replie="1"<!--{else}-->open<!--{/if}-->>
		<summary class="container-fluid cdf-resume">
			<div class="d-flex flex-wrap align-items-baseline">
				<h4 class="text-left text-gris mb-2 mr-4">Informations Adhérent</h4>
				<i class="fas fa-chevron-down cdf-chevron ml-auto" title="Replier / déplier"></i>
			</div>
		</summary>
	

		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="association_client">Association:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="association_client" name="association_client" value="<!--{$association_client}-->" readonly>
			</div>
			<label class="col-sm-2 col-form-label text-right" for="nom_client">Nom:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="nom_client" name="nom_client" value="<!--{$nom_client}-->" readonly>
			</div>
			<label class="col-sm-2 col-form-label text-right" for="prenom_client">Prénom:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="prenom_client" name="prenom_client" value="<!--{$prenom_client}-->" readonly>
			</div>		
		</div>


		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="adresse1_client">Adresse:</label>
			<div class="col-sm-6">
				<input type="text" class="form-control form-control-danger" id="adresse1_client" name="adresse1_client" value="<!--{$adresse1_client}-->" readonly >
			</div>
		
			<label class="col-sm-2 col-form-label text-right" for="cp_client">CP:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="cp_client" name="cp_client" value="<!--{$cp_client}-->" readonly>
			</div>
		</div>
		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="adresse2_client">&nbsp;</label>
			<div class="col-sm-6">
				<input type="text" class="form-control form-control-danger" id="adresse2_client" name="adresse2_client" value="<!--{$adresse2_client}-->" readonly >		
			</div>	
			<label class="col-sm-2 col-form-label text-right" for="ville_client">Ville:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="ville_client" name="ville_client" value="<!--{$ville_client}-->" readonly>
			</div>
		</div>
		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="adresse3_client">&nbsp;</label>
			<div class="col-sm-6">
				<input type="text" class="form-control form-control-danger" id="adresse3_client" name="adresse3_client" value="<!--{$adresse3_client}-->" readonly >
			</div>	
			<label class="col-sm-2 col-form-label text-right" for="adhesion_client">Adhésion:</label>
			<div class="col-sm-2">
				<input type="text" class="form-control form-control-danger" id="adhesion_client" name="adhesion_client" value="<!--{$adhesion_client}-->" readonly>
			</div>
		</div>

		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="telephone_client">Téléphone:</label>
			<div class="col-sm-2">
				<input type="tel" class="form-control form-control-danger<!--{if !$telephone_client}--> cdf-manquant<!--{/if}-->" id="telephone_client" name="telephone_client" value="<!--{$telephone_client}-->" <!--{if !$telephone_client}-->placeholder="non renseigné"<!--{/if}--> readonly >
			</div>
			<label class="col-sm-2 col-form-label text-right" for="email_client">Email:</label>
			<div class="col-sm-2">
				<input type="email" class="form-control form-control-danger<!--{if !$email_client}--> cdf-manquant<!--{/if}-->" id="email_client" name="email_client" value="<!--{$email_client}-->" <!--{if !$email_client}-->placeholder="non renseigné"<!--{/if}--> readonly>
			</div>
			<label class="col-sm-2 col-form-label text-right" for="libelle_statut_client">Statut adhérent:</label>
			<div class="col-sm-2">
				<input type="email" class="form-control form-control-danger" id="libelle_statut_client" name="libelle_statut_client" value="<!--{$libelle_statut_client}-->" readonly>
			</div>		
		</div>





		
		<div class="form-group row">
			<label class="col-sm-2 col-form-label" for="commentaire_client">Commentaire:</label>
			<div class="col-sm-10">
				<textarea class="form-control form-control-danger" id="commentaire_client" name="commentaire_client" rows="1" maxlength="280" placeholder="280 caractères max." readonly><!--{$commentaire_client}--></textarea>
				<div class="invalid-feedback">Veuillez saisir un commentaire valide</div>
			</div>
		</div>


		</details>

		<hr class="style-5 bg-vert">

	
		<div class="form-group row">		
			<div class="col-5">
				<h2 class="text-left text-gris mb-3">Liste des articles</h2>
			</div>		
			<div class="col-7 d-flex flex-wrap justify-content-end align-items-center" style="gap:.6rem">
				<div class="custom-control custom-checkbox mr-2" style="font-size:1rem">
					<input type="checkbox" class="custom-control-input" id="articles_reserves_en_premier">
					<label class="custom-control-label font-weight-bold" for="articles_reserves_en_premier" title="Place les articles réservés en haut de la liste">Réservés en premier</label>
				</div>
				<div class="custom-control custom-checkbox mr-3" style="font-size:1rem">
					<input type="checkbox" class="custom-control-input" id="articles_masquer_non_reserves">
					<label class="custom-control-label font-weight-bold" for="articles_masquer_non_reserves" title="Cache les articles dont la quantité réservée est 0 (à décocher pour en ajouter)">Masquer les non réservés</label>
				</div>
			
				<!--{if $action!='ajouter-valider'}-->
					<div class="custom-control custom-checkbox mr-3" style="font-size:1rem">
						<input type="checkbox" class="custom-control-input" id="reservation_classique" <!--{if $action=='modifier-valider-rc'}-->checked<!--{/if}--> onchange="window.location='reservations_formulaire.php?action='+(this.checked?'modifier-rc':'modifier')+'&id_reservation=<!--{$id_reservation}-->';">
						<label class="custom-control-label font-weight-bold" for="reservation_classique" title="Coché : liste de la réservation classique. Décoché : réservation normale.">Réservation classique</label>
					</div>
				<!--{/if}-->
					<a href="<!--{$smarty.session.nom_table}-->_liste.php?id_admin_menu=<!--{$smarty.session.id_admin_menu_selectionne}-->" class="btn btn-lg btn-danger" role="button" data-toggle="tooltip" data-placement="bottom" title="Annuler" aria-pressed="true"><i class="fas fa-times-circle fa-lg"></i></a>
					<!--{if $smarty.session.droit==1}-->
					<button id="btnSubmit" type="submit" class="btn btn-lg btn-vert" data-toggle="tooltip" data-placement="bottom" title="Valider"><i class="fas fa-check-circle fa-lg"></i></button>
						
						<!--{if $email_client!=''}-->
					<a href="" class="btn btn-info btn-lg" role="button" data-toggle="tooltip" data-placement="bottom" title="11 Valider et Envoyer la confirmation de la réservation" aria-pressed="true" onclick="Envoyer();"><i class="fas fa-envelope"></i></a>

						<!--{/if}-->
						
						
						
					<!--{/if}-->
					

			</div>

			
		</div>
	
		<div class="form-group row">

			<div class="col-12" id="tableau">
				<div class="row bg-gris text-white">
					<h5 class="col-4 text-left">&nbsp;Article</h5>
					<h5 class="col-2 text-center">Qté Inventaire</h5>
					<h5 class="col-2 text-center">Qté Dispo Avant</h5>
					<h5 class="col-2 text-center">Qté Réservée</h5>
					<h5 class="col-2 text-center">Qté Dispo Après</h5>
				</div>
				
				<!--{$compteur=0}-->
				<!--{$i=0}-->
				<!--{section name=liste_articles loop=$liste_articles}-->
				
					<!--{if $liste_articles[liste_articles].premier_article==1}-->
						<hr class="style-5 bg-vert">

					<!--{/if}-->		
			
			
			
				<!--{if $liste_articles[liste_articles].quantite_reservee>0}-->
					<!--{if $liste_articles[liste_articles].quantite_reservee>$liste_articles[liste_articles].quantite_actuelle}-->	
						<!--{$couleur_fond='bg-danger'}-->
					<!--{else}-->
						<!--{$couleur_fond='bg-vert'}-->
					<!--{/if}-->
					
				<!--{else if $i==0}-->
					<!--{$couleur_fond='bg-light'}-->
					<!--{$i=1}-->
				<!--{else}-->
					<!--{$couleur_fond='bg-grey'}-->
					<!--{$i=0}-->
				<!--{/if}-->
				
				<!--{if $liste_articles[liste_articles].id_etat_article=='1'}-->
					<!--{$picto_etat='<i class="fa fa-circle fa-xs text-success" title="Actif" aria-hidden="true"></i>'}-->
				<!--{elseif $liste_articles[liste_articles].id_etat_article=='2'}-->	
					<!--{$picto_etat='<i class="fa fa-circle fa-xs text-warning" title="Archivé" aria-hidden="true"></i>'}-->
				<!--{else}-->
					<!--{$picto_etat='<i class="fa fa-circle fa-xs text-danger" title="Supprimé" aria-hidden="true"></i>'}-->
				<!--{/if}-->

				
	
				

			
			
							
				
					<div id="ligne_<!--{$compteur}-->" name="ligne_<!--{$compteur}-->" class="row <!--{$couleur_fond}-->">
						<div class="col-4 text-left" data-carte="titre">
							<label class="col-form-label" for="qtetotale_<!--{$compteur}-->">&nbsp;<!--{$picto_etat}--> <!--{$liste_articles[liste_articles].designation}--></label>
							
							<!--{if $liste_articles[liste_articles].nom_fichier!=''}-->	
								<a href="fichiers/<!--{$liste_articles[liste_articles].nom_fichier}-->.<!--{$liste_articles[liste_articles].extension}-->" target="_blank" class="btn text-dark mr-3" role="button" data-toggle="tooltip" data-placement="bottom" title="Voir la photo de l'article" aria-hidden="true"><i class="fa fa-file-image-o" ></i></a>
							<!--{/if}-->
							
						</div>
						<div class="col-2 text-center" data-label="Inventaire">
							<input type="hidden" id="id_article_<!--{$compteur}-->" name="id_article_<!--{$compteur}-->" value="<!--{$liste_articles[liste_articles].id_article}-->" >

						<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
							<input type="number" class="form-control text-center" id="qtetotale_<!--{$compteur}-->" name="qtetotale_<!--{$compteur}-->" value="<!--{$liste_articles[liste_articles].quantite_totale}-->" readonly>
						<!--{else}-->
							<input type="number" class="form-control text-center" id="qtetotale_<!--{$compteur}-->" name="qtetotale_<!--{$compteur}-->" value="" readonly>
						<!--{/if}-->

						
						</div>
						<div class="col-2 text-center" data-label="Dispo avant">
						<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
							<input type="number" class="form-control text-center" id="qtedispoavant_<!--{$compteur}-->" name="qtedispoavant_<!--{$compteur}-->" title="<!--{if $liste_articles[liste_articles].periode_limitante|default:''}-->Limité par la période : <!--{$liste_articles[liste_articles].periode_limitante}--><!--{/if}-->" value="<!--{$liste_articles[liste_articles].quantite_actuelle}-->" readonly>
						<!--{else}-->
							<input type="number" class="form-control text-center" id="qtedispoavant_<!--{$compteur}-->" name="qtedispoavant_<!--{$compteur}-->" value="" readonly>
						<!--{/if}-->

						</div>
						<div class="col-2 text-center" data-label="Réservée">
						<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
							<input type="number" class="form-control text-center" id="qtereservee_<!--{$compteur}-->" name="qtereservee_<!--{$compteur}-->" value="<!--{$liste_articles[liste_articles].quantite_reservee}-->" onChange="Soustraction(<!--{$compteur}-->);" <!--{$readonly}-->>
						<!--{else}-->
							<input type="number" class="form-control text-center" id="qtereservee_<!--{$compteur}-->" name="qtereservee_<!--{$compteur}-->" value="<!--{$liste_articles[liste_articles].quantite_reservee}-->" onChange="Soustraction(<!--{$compteur}-->);" readonly>
						<!--{/if}-->
						</div>
						<div class="col-2 text-center" data-label="Dispo après">
						<!--{if $date_retour_temp>=$aujourdhui_temp}-->	
							<input type="number" class="form-control text-center" id="resultat_<!--{$compteur}-->" name="resultat_<!--{$compteur}-->" value="<!--{$liste_articles[liste_articles].quantite_apres}-->" readonly>
						<!--{else}-->
							<input type="number" class="form-control text-center" id="resultat_<!--{$compteur}-->" name="resultat_<!--{$compteur}-->" value="" readonly>
						<!--{/if}-->
						</div>
					</div>
					
					
					
					<script>
					
						$("#ligne_"+<!--{$compteur}-->).hover(function() {	

							if($(this).hasClass('<!--{$couleur_fond}-->'))
							{
								$(this).removeClass('<!--{$couleur_fond}--> text-dark');
								$(this).addClass('bg-secondary text-white');
							}
							else{
								$(this).removeClass('bg-secondary text-white');
								$(this).addClass('<!--{$couleur_fond}--> text-dark');	
							}
						});
					</script>	
					
					<!--{$compteur = ($compteur+1)}-->
				<!--{/section}-->
				

		<!--{/if}-->
				<script>
				

					

					function Envoyer()
					{
						$('#envoyer').val('oui');	
							
						$('#formulaire-reservations').submit().delay(3000);

						alert('Envoie un email.');
						//$("#formulaire-reservations").submit();						
					}

					
				
				
				
					function Soustraction(numero) 
					{ 
						var dispoavant = parseInt(document.getElementById("qtedispoavant_"+numero).value); 
						var reserve = parseInt(document.getElementById("qtereservee_"+numero).value); 
					
						if(dispoavant == reserve)
						{
							document.getElementById("resultat_"+numero).value = '0';
						}
						else if(reserve<0)
						{
							alert("Vous ne pouvez réserver une valeur < 0");
							document.getElementById("qtereservee_"+numero).value = 0;
							document.getElementById("resultat_"+numero).value = '0';
						}
						else if(dispoavant != "" && reserve != "" && dispoavant>=reserve) 
						{ 		   
						   var resultat_ = parseFloat(dispoavant) - parseFloat(reserve);
						   document.getElementById("resultat_"+numero).value = resultat_.toFixed(2);
						} 
						else if(dispoavant<reserve)
						{
							document.getElementById("qtereservee_"+numero).value = dispoavant;
							document.getElementById("resultat_"+numero).value = '0';
							alert("Vous ne pouvez réserver plus que le stock Dispo Avant");
						}
						else 
						{
						   document.getElementById("resultat_"+numero).value = "0";
						}
						
						if(document.getElementById("qtereservee_"+numero).value !="" && document.getElementById("qtereservee_"+numero).value>0)
						{
							document.getElementById("ligne_"+numero).className = "row bg-vert text-white";
						}
						else if(document.getElementById("qtereservee_"+numero).value !="" && document.getElementById("qtereservee_"+numero).value==0)
						{
							if(numero/2 == Math.round(numero/2)) 
							{
								document.getElementById("ligne_"+numero).className = "row bg-light";
							}
							else 
							{
								document.getElementById("ligne_"+numero).className = "row bg-grey";
							}
							   
						}
							
					}
					
					
					var aujourdhui = new Date();
					var datemin = new Date();
					datemin.setDate(aujourdhui.getDate()-5);	
					var datemax = new Date();
					datemax.setDate(aujourdhui.getDate()+365);						
					
					<!--{if $action<>'modifier-valider-rc'}-->	
					
						$('#date_depart').datepicker({ 
							uiLibrary: 'bootstrap4', 
							iconsLibrary: 'fontawesome', 
							modal: true, 
							header: true, 
							footer: true,
							locale: 'fr-fr',
							format: 'dd-mm-yyyy',
							weekStartDay: 1,
							disableDaysOfWeek: [0, 2, 3, 4, 6],
							minDate: datemin,
							maxDate: datemax,				
							keyboardNavigation: true,
						});		
	
	
						/*
						$('#date_retour').datepicker({ 
							uiLibrary: 'bootstrap4', 
							iconsLibrary: 'fontawesome', 
							modal: true, 
							header: true, 
							footer: true,
							locale: 'fr-fr',
							format: 'dd-mm-yyyy',
							weekStartDay: 1,
							disableDaysOfWeek: [0, 2, 3, 4, 6],
							minDate: datemin,
							maxDate: (datemax),				
							keyboardNavigation: true,
						});		
						*/
						
						$('#date_don').datepicker({ 
							uiLibrary: 'bootstrap4', 
							iconsLibrary: 'fontawesome', 
							modal: true, 
							header: true, 
							footer: true,
							locale: 'fr-fr',
							format: 'dd-mm-yyyy',
							weekStartDay: 1,
							maxDate: (datemax),				
							keyboardNavigation: true,
						});		
					<!--{/if}-->

				</script>
			</div>			
			
		</div>
		
		
		<div class="form-group row mr-1 float-right">
			<a href="<!--{$smarty.session.nom_table}-->_liste.php?id_admin_menu=<!--{$smarty.session.id_admin_menu_selectionne}-->" class="btn btn-lg btn-danger" role="button" data-toggle="tooltip" data-placement="bottom" title="Annuler" aria-pressed="true"><i class="fas fa-times-circle fa-lg"></i></a>
			<!--{if $smarty.session.droit==1}-->
				&nbsp;&nbsp;&nbsp;
				<button id="btnSubmit" type="submit" class="btn btn-lg btn-vert" data-toggle="tooltip" data-placement="bottom" title="Valider"><i class="fas fa-check-circle fa-lg"></i></button>
				
				<!--{if $email_client!=''}-->
					&nbsp;&nbsp;&nbsp;
							
					<a href="" class="btn btn-info btn-lg" role="button" data-toggle="tooltip" data-placement="bottom" title="33 Valider et Envoyer la confirmation de la réservation" aria-pressed="true" onclick="Envoyer();"><i class="fas fa-envelope"></i></a>


				<!--{/if}-->
			<!--{/if}-->
		</div>		


		<div class="container-fluid">		
			<hr class="style-5 mt-5 bg-vert">
			<div class="text-left text-gris">
				<b>Qté Totale :</b> stock au dernier inventaire <br />
				<b>Qté Disponible Avant :</b> quantité totale - (toutes les réservations sorties jusqu'à la veille et dont le retour est au moins au lendemain) <br />
				<b>Qté Réservée :</b> quantité à réserver pour ce client <br />
				<b>Qté Disponible Après :</b> quantité totale - (toutes les réservations sorties jusqu'à la veille et dont le retour est au moins au lendemain) - (Qté réservée) <br /><br />
			</div>
		</div>

		
	</form> 		
	<script>
		
		$('#formulaire-reservations').submit(function() {
		
			var id_reservation = $('#id_reservation').val();
			var id_client = $('#id_client').val();
			var nom_client =  $("#id_client option[value="+id_client+"]").text();

			if(id_reservation==0)
			{
				var status = confirm("Confirmez-vous la réservation de "+ nom_client +" départ le "+$("#date_depart").val()+" et le retour le "+$("#date_retour").val()+" ?");
				if(status == false){
					return false;
				}
				else
				{
					return true; 
				}
			}
			else
			{
				return true; 
			}
		});
		
	
		$('#formulaire-reservations').keypress(function(e){
			if( e.which == 13 ){e.preventDefault();}
		});
	</script>

</body>
</html>