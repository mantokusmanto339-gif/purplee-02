Untuk akses via https://localhost:8443/ (Laragon), pastikan:
1) Di Laragon: Enable SSL untuk project dan pastikan port 8443 aktif.
2) Di .env: APP_URL=https://localhost:8443
3) Jangan pakai sqlite jika driver sqlite PDO tidak tersedia.
4) Restart Laragon/nginx/apache setelah perubahan.

Tidak ada perubahan aplikasi khusus untuk dashboard; hanya perlu konfigurasi APP_URL/SSL.

