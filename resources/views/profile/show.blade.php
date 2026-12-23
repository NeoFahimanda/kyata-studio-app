@extends('layouts.app')

@section('title', 'Profil')

@section('content')
    <h1>Profil</h1>

    <table>
        <tr>
            <th>Nama</th>
            <td>{{ $user->name }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $user->email }}</td>
        </tr>
        <tr>
            <th>Role</th>
            <td>{{ ucfirst($user->role) }}</td>
        </tr>
    </table>

    <section class="dashboard-panel push-settings" aria-labelledby="push-settings-heading">
        <h2 id="push-settings-heading">Notifikasi Browser</h2>
        <p>Terima pemberitahuan order dan stok penting dari Kyata Art Studio.</p>
        <div class="push-controls">
            <button
                class="btn"
                id="push-toggle"
                type="button"
                data-subscribe-url="{{ route('push.subscribe') }}"
                data-unsubscribe-url="{{ route('push.unsubscribe.post') }}"
                disabled
            >Memeriksa dukungan…</button>
            <button class="btn btn-muted" id="push-test" type="button"
                data-test-url="{{ route('push.test') }}" disabled>Tes Notif</button>
            <span class="push-status" id="push-status" role="status" aria-live="polite"></span>
        </div>
    </section>

    <h2>Ganti Nama</h2>
    <form action="{{ route('profile.name.update') }}" method="POST">
        @csrf

        <label for="name">Nama</label>
        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" required>
        @error('name')
            <div class="error">{{ $message }}</div>
        @enderror

        <button type="submit" class="btn">Perbarui Nama</button>
    </form>

    <h2>Ganti Password</h2>
    <form action="{{ route('profile.password.update') }}" method="POST">
        @csrf

        <label for="current_password">Password Lama</label>
        <input type="password" name="current_password" id="current_password" autocomplete="current-password">
        @error('current_password')
            <div class="error">{{ $message }}</div>
        @enderror

        <label for="password">Password Baru</label>
        <input type="password" name="password" id="password" autocomplete="new-password">
        @error('password')
            <div class="error">{{ $message }}</div>
        @enderror

        <label for="password_confirmation">Konfirmasi Password Baru</label>
        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password">

        <button type="submit" class="btn">Perbarui Password</button>
    </form>

    <script>
        (() => {
            const button = document.getElementById('push-toggle');
            const testButton = document.getElementById('push-test');
            const status = document.getElementById('push-status');
            const publicKey = document.querySelector('meta[name="vapid-public-key"]')?.content;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const supported = window.isSecureContext
                && 'serviceWorker' in navigator
                && 'PushManager' in window
                && 'Notification' in window;

            if (!button || !status) return;

            const setUnsupported = (message) => {
                button.disabled = true;
                button.textContent = 'Notifikasi tidak tersedia';
                testButton.disabled = true;
                status.textContent = message;
            };

            const encodeApplicationServerKey = (key) => {
                const padding = '='.repeat((4 - key.length % 4) % 4);
                const decoded = atob((key + padding).replace(/-/g, '+').replace(/_/g, '/'));

                return Uint8Array.from(decoded, (character) => character.charCodeAt(0));
            };

            const send = async (url, method, body) => {
                const response = await fetch(url, {
                    method,
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(body),
                });

                if (!response.ok) {
                    let message = 'Permintaan notifikasi gagal. Coba lagi.';
                    try {
                        const payload = await response.json();
                        message = payload.message || Object.values(payload.errors || {}).flat()[0] || message;
                    } catch (error) {
                        console.error('Kyata push response could not be read:', error);
                    }
                    throw new Error(message);
                }
            };

            const refresh = async () => {
                if (!supported) {
                    setUnsupported('Gunakan browser yang mendukung notifikasi di koneksi HTTPS.');
                    return null;
                }

                try {
                    const registration = await navigator.serviceWorker.ready;
                    const subscription = await registration.pushManager.getSubscription();

                    if (subscription) {
                        button.disabled = false;
                        button.textContent = 'Matikan Notif HP';
                        testButton.disabled = false;
                        status.textContent = 'Notifikasi aktif di browser ini.';
                        return subscription;
                    }

                    testButton.disabled = true;
                    if (Notification.permission === 'denied') {
                        setUnsupported('Izin diblokir browser. Ubah izin situs di pengaturan browser.');
                        return null;
                    }

                    if (!publicKey) {
                        setUnsupported('VAPID belum dikonfigurasi oleh administrator.');
                        return null;
                    }

                    button.disabled = false;
                    button.textContent = 'Aktifkan Notif HP';
                    status.textContent = Notification.permission === 'granted'
                        ? 'Izin tersedia. Aktifkan notifikasi untuk browser ini.'
                        : 'Browser akan meminta izin saat tombol diaktifkan.';
                    return null;
                } catch (error) {
                    setUnsupported('Service worker belum siap. Muat ulang halaman dan coba lagi.');
                    console.error('Kyata push status could not be checked:', error);
                    return null;
                }
            };

            button.addEventListener('click', async () => {
                button.disabled = true;
                let errorMessage = '';

                try {
                    const registration = await navigator.serviceWorker.ready;
                    const existingSubscription = await registration.pushManager.getSubscription();

                    if (existingSubscription) {
                        await send(button.dataset.unsubscribeUrl, 'POST', {
                            endpoint: existingSubscription.endpoint,
                        });
                        await existingSubscription.unsubscribe();
                    } else {
                        let permission = Notification.permission;
                        if (permission === 'default') permission = await Notification.requestPermission();
                        if (permission !== 'granted') throw new Error('Izin notifikasi tidak diberikan.');

                        const subscription = await registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: encodeApplicationServerKey(publicKey),
                        });

                        try {
                            await send(button.dataset.subscribeUrl, 'POST', subscription.toJSON());
                        } catch (error) {
                            try {
                                await subscription.unsubscribe();
                            } catch (cleanupError) {
                                console.error('Kyata push subscription cleanup failed:', cleanupError);
                            }
                            throw error;
                        }
                    }
                } catch (error) {
                    errorMessage = error.message || 'Pengaturan notifikasi gagal.';
                }

                await refresh();
                if (errorMessage) status.textContent = errorMessage;
            });

            testButton.addEventListener('click', async () => {
                testButton.disabled = true;
                let message = '';
                try {
                    await send(testButton.dataset.testUrl, 'POST', {});
                    message = 'Permintaan tes notifikasi diproses.';
                } catch (error) {
                    message = error.message || 'Tes notifikasi gagal.';
                }
                await refresh();
                status.textContent = message;
            });

            refresh();
        })();
    </script>
@endsection
