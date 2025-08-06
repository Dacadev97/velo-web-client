<!DOCTYPE html>
<html>
<head>
    <title>Confirmar Congelación</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 50px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 400px; margin: 0 auto; text-align: center; }
        .icon { font-size: 48px; color: #f59e0b; margin-bottom: 20px; }
        h1 { color: #374151; margin-bottom: 20px; font-size: 24px; }
        p { color: #6b7280; margin-bottom: 30px; line-height: 1.5; }
        .buttons { display: flex; gap: 10px; justify-content: center; }
        .btn { padding: 12px 24px; border: none; border-radius: 6px; text-decoration: none; font-weight: 500; cursor: pointer; }
        .btn-primary { background: #f59e0b; color: white; }
        .btn-secondary { background: #e5e7eb; color: #374151; }
        .btn:hover { opacity: 0.9; }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">⚠️</div>
        <h1>Confirmar Congelación</h1>
        <p>¿Estás seguro de que deseas congelar la membresía de <strong>{{ $membresia->usuario->nombre }}</strong>?</p>
        
        <div class="buttons">
            <a href="{{ route('filament.admin.resources.membresias.index') }}" class="btn btn-secondary">Cancelar</a>
            <a href="{{ route('membresia.confirmar-congelar', $membresia) }}" class="btn btn-primary">Sí, Congelar</a>
        </div>
    </div>
</body>
</html>
