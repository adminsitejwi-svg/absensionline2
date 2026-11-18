<div class="relative">
    <input type="password" id="{{ $id }}" name="{{ $name ?? $id }}" class="lg-input pr-16"
        placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete ?? 'current-password' }}" required>
    <button type="button" onclick="togglePassword('{{ $id }}', this)" class="lg-hide"
        aria-label="Tampilkan / sembunyikan password" title="Tampilkan password"><i class="ti ti-eye-off"></i></button>
</div>
