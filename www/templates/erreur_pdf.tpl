<!--{include file="header.tpl"}-->

	<div class="container-fluid">

		<div class="row justify-content-center">
			<div class="col-8 border border-vert bg-light pt-3 pb-3">
				<h4 class="<!--{if $erreur_pdf_aucune_donnee}-->font-weight-bold<!--{else}-->text-danger font-weight-bold<!--{/if}-->">
					<i class="fas <!--{if $erreur_pdf_aucune_donnee}-->fa-info-circle<!--{else}-->fa-exclamation-triangle<!--{/if}-->"></i>&nbsp;
					<!--{$erreur_pdf_titre|escape}-->
				</h4>
				<p class="mt-3"><!--{$erreur_pdf_message|escape}--></p>

				<!--{if $erreur_pdf_detail!=''}-->
					<p class="mb-1">Message émis par l'application :</p>
					<pre class="p-2 border" style="white-space:pre-wrap; color:inherit; background:transparent;"><!--{$erreur_pdf_detail|escape}--></pre>
				<!--{/if}-->

				<a class="btn btn-vert mt-2" href="impressions.php"><i class="fas fa-arrow-left"></i>&nbsp; Retour aux impressions</a>
			</div>
		</div>

	</div>

</body>
</html>
