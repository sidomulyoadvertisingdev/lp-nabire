<fieldset class="block">
    <legend>Blok</legend>
    <div class="grid">
        <label>Jenis blok
            <select data-field="type" name="blocks[{{ $position }}][type]">
                @foreach($types as $type => $label)
                    <option value="{{ $type }}" @selected($block['type'] === $type)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Judul blok <input data-field="heading" name="blocks[{{ $position }}][heading]" maxlength="160" value="{{ $block['heading'] ?? '' }}"></label>
    </div>
    <label>Isi blok <textarea data-field="body" name="blocks[{{ $position }}][body]" maxlength="2500" rows="2">{{ $block['body'] ?? '' }}</textarea></label>
    <input type="hidden" data-field="enabled" name="blocks[{{ $position }}][enabled]" value="0">
    <label class="check"><input type="checkbox" data-field="enabled" name="blocks[{{ $position }}][enabled]" value="1" @checked($block['enabled'])> Tampilkan blok</label>
    <div class="actions">
        <button type="button" data-action="up">Naikkan</button>
        <button type="button" data-action="down">Turunkan</button>
        <button type="button" data-action="remove">Hapus</button>
    </div>
</fieldset>
