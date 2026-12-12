<?php
// Tabel pesanan. Butuh $orders. Set $showActions = true untuk tombol verifikasi.
$showActions = $showActions ?? false;
?>
<div class="table-card">
    <table>
        <thead>
            <tr>
                <th>Kode Pesanan</th>
                <th>Tanggal</th>
                <th>Pemesan</th>
                <th>Kategori</th>
                <th>Jumlah</th>
                <th>Total</th>
                <th>Status</th>
                <th>Status Email</th>
                <?php if ($showActions): ?><th>Bukti</th><th>Aksi</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
            <?php [$stateLabel, $stateClass] = orderState($order['booking_status'], $order['payment_status']); ?>
            <tr>
                <td data-label="Kode"><strong><?= e($order['booking_code']) ?></strong></td>
                <td data-label="Tanggal">
                    <div><?= date('d/m/Y', strtotime($order['booking_date'])) ?>
                    <small><?= date('H:i', strtotime($order['booking_date'])) ?></small></div>
                </td>
                <td data-label="Pemesan">
                    <div><?= e($order['user_name']) ?><small><?= e($order['email']) ?></small></div>
                </td>
                <td data-label="Kategori"><?= e($order['ticket_name'] ?? '-') ?></td>
                <td data-label="Jumlah"><?= (int) $order['total_tickets'] ?> tiket</td>
                <td data-label="Total"><span class="money"><?= rupiah($order['total_amount']) ?></span></td>
                <td data-label="Status"><span class="badge <?= $stateClass ?>"><?= $stateLabel ?></span></td>
                <td data-label="Status Email">
                    <?php
                    $emailStatus = $order['email_status'] ?? '';
                    ?>

                    <?php if ($emailStatus === 'sent'): ?>
                        <span class="badge success">Terkirim</span>
                    <?php elseif ($emailStatus === 'failed'): ?>
                        <span class="badge danger">Gagal</span>
                    <?php elseif ($emailStatus === 'sending'): ?>
                        <span class="badge warning">Diproses</span>
                    <?php elseif ($order['booking_status'] === 'confirmed'): ?>
                        <span class="badge muted">Belum dikirim</span>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>

                <?php if ($showActions): ?>
                    <td data-label="Bukti">
                        <?php if (!empty($order['payment_proof'])): ?>
                            <div>
                                <a href="../assets/images/payments/<?= e(rawurlencode(basename($order['payment_proof']))) ?>"
                                   target="_blank" rel="noopener">Lihat bukti</a>
                                <small><?= e($order['payment_method']) ?></small>
                            </div>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                                        <td data-label="Aksi">
                        <div class="actions">
                            <?php if ($order['payment_status'] === 'pending' && $order['booking_status'] === 'pending'): ?>
                                <?php foreach (['confirm' => ['Konfirmasi', 'confirm', 'mengonfirmasi'], 'reject' => ['Tolak', 'secondary', 'menolak']] as $action => [$text, $class, $verb]): ?>
                                    <form method="POST" data-confirm="Yakin ingin <?= $verb ?> pembayaran ini?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="payment_id" value="<?= (int) $order['payment_id'] ?>">
                                        <input type="hidden" name="action" value="<?= $action ?>">
                                        <button type="submit" class="button <?= $class ?>"><?= $text ?></button>
                                    </form>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <?php if (
                                $order['booking_status'] === 'confirmed' &&
                                in_array($emailStatus, ['failed', 'sending'], true)
                            ): ?>
                                <form method="POST" data-confirm="Kirim ulang seluruh e-ticket ke email pembeli?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="booking_id" value="<?= (int) $order['id'] ?>">
                                    <input type="hidden" name="action" value="resend_email">
                                    <button type="submit" class="button secondary">
                                        Kirim Ulang
                                    </button>
                                </form>
                            <?php endif; ?>

                            <form method="POST" data-confirm="Hapus pesanan ini? Data tiket dan pembayarannya ikut terhapus permanen.">
                                <?= csrfField() ?>
                                <input type="hidden" name="booking_id" value="<?= (int) $order['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="button danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>

        <?php if (!$orders): ?>
            <tr><td colspan="<?= $showActions ? 10 : 8 ?>" class="empty">Tidak ada pesanan.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
