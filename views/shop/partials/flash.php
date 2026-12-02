<?php
/**
 * AMSVA Marketplace — Flash message container.
 *
 * @var array $amsva_flash  [['type' => 'success', 'message' => '...'], ...]
 */
?>
<?php foreach (($amsva_flash ?? []) as $amsva_message): ?>
    <div data-amsva-flash="<?= View::e($amsva_message['type'] ?? 'info') ?>" data-amsva-message="<?= View::e($amsva_message['message'] ?? '') ?>"></div>
<?php endforeach; ?>
