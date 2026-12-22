<!--{include file="header.tpl"}-->

	<div class="container-fluid">

		<div class="row">
			<div class="col-12 border border-vert bg-light pt-3 pb-2">
				<h4 class="font-weight-bold">Dons et cotisations sur une période</h4>
				<p>Liste les adhérents ayant une réservation avec don dont le <b>retour</b> tombe dans la période, compare leur cotisation de l'année à la cotisation attendue, et permet de la mettre à jour. Sont dispensés de cotisation (adhérents de fait) : les administrateurs du comité, les annonceurs et les associations de la commune. Ils sont listés mais jamais modifiés.</p>

				<!--{if $erreur!=''}--><p class="text-danger font-weight-bold"><i class="fas fa-exclamation-triangle"></i>&nbsp;<!--{$erreur|escape}--></p><!--{/if}-->

				<form id="formulaire-analyse" method="POST" action="administration.php">
					<input type="hidden" name="action" value="analyser">
					<div class="form-group row">
						<label class="col-sm-1 col-form-label" for="date_debut"><b>Du</b></label>
						<div class="col-sm-2"><input type="text" class="form-control" id="date_debut" name="date_debut" value="<!--{$date_debut|escape}-->" onkeydown="return false"></div>
						<label class="col-sm-1 col-form-label text-right" for="date_fin"><b>au</b></label>
						<div class="col-sm-2"><input type="text" class="form-control" id="date_fin" name="date_fin" value="<!--{$date_fin|escape}-->" onkeydown="return false"></div>
						<label class="col-sm-2 col-form-label text-right" for="montant_cotisation"><b>Cotisation (€)</b></label>
						<div class="col-sm-1"><input type="text" class="form-control" id="montant_cotisation" name="montant_cotisation" value="<!--{$montant_cotisation|escape}-->" inputmode="decimal"></div>
						<label class="col-sm-2 col-form-label text-right" for="annee_cotisation" title="Par défaut : exercice (octobre → septembre) contenant la date de fin"><b>Exercice</b></label>
						<div class="col-sm-1"><input type="text" class="form-control" id="annee_cotisation" name="annee_cotisation" value="<!--{$annee_cotisation|escape}-->" placeholder="auto" maxlength="4" inputmode="numeric"></div>
					</div>
					<button type="submit" class="btn btn-vert"><i class="fas fa-search"></i>&nbsp; Analyser</button>
					<script>
						$.each(['#date_debut', '#date_fin'], function (i, id) {
							$(id).datepicker({ uiLibrary: 'bootstrap4', iconsLibrary: 'fontawesome', modal: true, header: true, footer: true, locale: 'fr-fr', format: 'dd-mm-yyyy', weekStartDay: 1, keyboardNavigation: true });
						});
					</script>
				</form>
			</div>
		</div>

		<!--{if $resultat!==null}-->
		<div class="row mt-3">
			<div class="col-12 border border-vert bg-light pt-3 pb-3">
				<h5 class="font-weight-bold">
					<!--{$resultat|@count}--> adhérent(s) avec don — total <!--{$total_dons}--> € —
					cotisation <!--{$annee_cotisation_analysee}--> - <!--{$annee_cotisation_analysee+1}--> attendue : <!--{$montant_cotisation}--> €
					— <span class="<!--{if $nb_a_corriger>0}-->text-danger<!--{/if}-->"><!--{$nb_a_corriger}--> à mettre à jour</span> — <span class="<!--{if $nb_a_jour>0}-->text-success<!--{/if}-->"><!--{$nb_a_jour}--> à jour</span><!--{if $nb_dispenses>0}--> — <!--{$nb_dispenses}--> dispensé(s)<!--{/if}-->
				</h5>

				<!--{if $resultat|@count==0}-->
					<p class="mb-0">Aucune réservation avec don sur cette période.</p>
				<!--{else}-->
				<form id="formulaire-appliquer" method="POST" action="administration.php" onsubmit="return confirm('Mettre à jour la cotisation des adhérents cochés ?');">
					<input type="hidden" name="action" value="appliquer">
					<input type="hidden" name="date_debut" value="<!--{$date_debut|escape}-->">
					<input type="hidden" name="date_fin" value="<!--{$date_fin|escape}-->">
					<input type="hidden" name="montant_cotisation" value="<!--{$montant_cotisation|escape}-->">
					<input type="hidden" name="annee_cotisation" value="<!--{$annee_cotisation_analysee}-->">

					<div class="table-responsive">
					<table class="table table-hover table-striped table-sm">
						<thead class="thead-gris text-white">
							<tr>
								<th><input type="checkbox" id="tout_cocher" title="Tout cocher / décocher"></th>
								<th>Association</th>
								<th>Adhérent</th>
								<th class="text-center">Réservations</th>
								<th class="text-right">Dons</th>
								<th class="text-right">Cotisation actuelle</th>
								<th>Comparaison</th>
							</tr>
						</thead>
						<tbody>
						<!--{foreach from=$resultat item=client}-->
							<tr>
								<td><input type="checkbox" class="coche-client" name="clients[]" value="<!--{$client.id_client}-->" <!--{if $client.statut=='dispense'}-->disabled<!--{elseif $client.statut!='conforme'}-->checked<!--{/if}-->></td>
								<td><!--{$client.association|escape}--></td>
								<td><!--{$client.nom|escape}--> <!--{$client.prenom|escape}--><!--{if $client.ville!=''}--> - <!--{$client.ville|escape}--><!--{/if}--></td>
								<td class="text-center"><!--{$client.nb_reservations}--></td>
								<td class="text-right"><!--{$client.total_don}--> €</td>
								<td class="text-right"><!--{if $client.montant_adhesion===null or $client.montant_adhesion==0}-->—<!--{else}--><!--{$client.montant_adhesion}--> €<!--{/if}--></td>
								<td><span style="font-size:1rem"><!--{* l'interface moderne met la dernière colonne à 0 (boutons des listes) *}-->
									<!--{if $client.statut=='dispense'}--><i class="fas fa-user-shield text-info"></i> Dispensé (<!--{$client.motif_dispense|escape}-->)
									<!--{elseif $client.statut=='conforme'}--><i class="fas fa-check-circle text-success"></i> Conforme
									<!--{elseif $client.statut=='absente'}--><i class="fas fa-exclamation-circle text-danger"></i> Cotisation non payée
									<!--{else}--><i class="fas fa-exclamation-triangle text-warning"></i> Différente (<!--{$client.montant_adhesion}--> € au lieu de <!--{$montant_cotisation}--> €)<!--{/if}-->
								</td>
							</tr>
						<!--{/foreach}-->
						</tbody>
					</table>
					</div>

					<button type="submit" class="btn btn-vert"><i class="fas fa-check-circle"></i>&nbsp; Appliquer aux adhérents cochés</button>
					<span class="ml-2">fixe la cotisation à <b><!--{$montant_cotisation}--> €</b> pour <b><!--{$annee_cotisation_analysee}--> - <!--{$annee_cotisation_analysee+1}--></b></span>
					<script>
						$('#tout_cocher').on('change', function () { $('.coche-client').prop('checked', this.checked); });
					</script>
				</form>
				<!--{/if}-->
			</div>
		</div>
		<!--{/if}-->

	</div>

</body>
</html>
