@include('errors.minimal-bomoko', ['code' => 403, 'title' => 'Accès refusé', 'text' => $exception->getMessage() ?: "Vous n'avez pas accès à cette page."])
