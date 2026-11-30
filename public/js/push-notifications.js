document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('enable-push-notifications');

    if (!button) return;

    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        button.textContent = 'Notificaciones no compatibles';
        button.disabled = true;
        return;
    }

    button.addEventListener('click', async () => {
        button.disabled = true;

        try {
            const permission = await Notification.requestPermission();

            if (permission !== 'granted') {
                throw new Error('No se concedió permiso para las notificaciones.');
            }

            const registration = await navigator.serviceWorker.register('/sw.js');

            const response = await fetch('/paciente/push/vapid-public-key');
            if (!response.ok) throw new Error('No se pudo obtener la clave pública.');

            const { publicKey } = await response.json();

            const applicationServerKey = Uint8Array.from(
                atob(publicKey.replace(/-/g, '+').replace(/_/g, '/')),
                char => char.charCodeAt(0)
            );

            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey
            });

            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

            const saved = await fetch('/paciente/push-subscription', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify(subscription)
            });

            if (!saved.ok) throw new Error('No se pudo registrar el dispositivo.');

            alert('¡Notificaciones activadas correctamente!');
            button.textContent = 'Notificaciones activadas';

        } catch (error) {
            console.error(error);
            alert(error.message || 'No se pudieron activar las notificaciones.');
            button.disabled = false;
        }
    });
});
