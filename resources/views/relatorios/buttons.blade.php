<form method="POST" action="{{ route('relatorios.gerais.gerar') }}">
	@csrf
	<button type="submit" class="btn btn-primary" title="Gerar agora">Gerar agora</button>
</form>

{{-- Se preferir, o botão pode enfileirar a geração em vez de executar sincronamente. --}}
