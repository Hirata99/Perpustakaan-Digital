{{-- ===================== BUKU ===================== --}}
<div class="ph">
  <div>
    <h2>Buku</h2>
    <p class="sub">Data judul buku beserta penulis, kategori, dan penerbitnya</p>
  </div>
  <a class="btn" href="{{ route('koleksi.buku.create') }}">+ Tambah buku</a>
</div>

<form id="form-filter-buku" class="bar" method="get" action="{{ route('koleksi') }}">
  <input type="hidden" name="tab" value="buku">
  <div class="f">
    <label for="bk-q">Cari buku</label>
    <input
      id="bk-q"
      name="q"
      value="{{ request('q') }}"
      placeholder="Judul atau ISBN"
      autocomplete="off"
    >
  </div>
  <a
    id="btn-reset-buku"
    class="btn sec"
    href="{{ route('koleksi', ['tab' => 'buku']) }}"
    @if (!request()->filled('q')) style="display:none" @endif
  >Reset</a>
</form>


<div id="bk-panel-wrap" class="panel flush">
  @if ($books->isEmpty())
    <div class="empty">Belum ada buku.</div>
  @else
    <div class="tw">
      <table>
        <thead>
          <tr>
            <th>Buku</th>
            <th>Penulis</th>
            <th>Kategori</th>
            <th>Penerbit</th>
            <th>Stok</th>
            <th class="acts">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($books as $b)
            <tr data-buku-search="{{ strtolower($b->judul . ' ' . $b->isbn . ' ' . $b->authors->pluck('nama_penulis')->join(' ') . ' ' . ($b->publisher?->nama_penerbit ?? '')) }}">
              <td>
                <div class="cell">
                  @if ($b->cover_image)
                    <img class="thumb" src="{{ asset('storage/' . $b->cover_image) }}" alt="Cover {{ $b->judul }}">
                  @else
                    <div class="thumb">📖</div>
                  @endif
                  <div>
                    <b>{{ $b->judul }}</b><br>
                    <small>ISBN {{ $b->isbn }} · {{ $b->tahun_terbit }}</small>
                  </div>
                </div>
              </td>
              <td>{{ $b->authors->pluck('nama_penulis')->join(', ') ?: '—' }}</td>
              <td>
                @foreach ($b->categories as $c)
                  <span class="badge">{{ $c->nama_kategori }}</span>
                @endforeach
              </td>
              <td>{{ $b->publisher?->nama_penerbit ?? '—' }}</td>
              <td>
                <span class="badge {{ $b->stok_tersedia > 0 ? 'ok' : 'bad' }}">
                  {{ $b->stok_tersedia }} / {{ $b->total_stok }}
                </span>
              </td>
              <td class="acts">
                <div style="display:inline-flex;gap:6px;align-items:center;justify-content:flex-end;white-space:nowrap">
                  <a
                    class="btn sm sec"
                    href="{{ route('koleksi.buku.eksemplar', $b->id) }}"
                    title="Lihat Eksemplar"
                    aria-label="Lihat Eksemplar"
                    style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center"
                  >
                    <i class="bi bi-upc-scan"></i>
                  </a>

                  <a
                    class="btn sm sec"
                    href="{{ route('koleksi.buku.edit', $b->id) }}"
                    title="Ubah Buku"
                    aria-label="Ubah Buku"
                    style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center"
                  >
                    <i class="bi bi-pencil"></i>
                  </a>

                  <form
                    method="post"
                    action="{{ route('koleksi.destroy', ['buku', $b->id]) }}"
                    class="form-hapus-buku"
                    data-judul="{{ $b->judul }}"
                    style="margin:0;display:inline-flex"
                  >
                    @csrf
                    @method('DELETE')
                    <button
                      type="submit"
                      class="btn sm bad"
                      title="Hapus Buku"
                      aria-label="Hapus Buku"
                      style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center"
                    >
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
  <div class="pg">{{ $books->withQueryString()->links() }}</div>
</div>

{{-- SweetAlert2 & Live Filter --}}
@push('scripts')
<script>
(function () {
  const formFilter = document.getElementById('form-filter-buku');
  const inputCari = document.getElementById('bk-q');
  const btnReset = document.getElementById('btn-reset-buku');
  const panelWrap = document.getElementById('bk-panel-wrap');

  function bindHapusBuku() {
    if (!panelWrap) return;

    panelWrap.querySelectorAll('.form-hapus-buku').forEach(function (formHapus) {
      if (formHapus.dataset.swalBound === '1') return;
      formHapus.dataset.swalBound = '1';

      let sedangHapus = false;

      formHapus.addEventListener('submit', function (e) {
        if (sedangHapus) {
          e.preventDefault();
          return;
        }

        const judul = formHapus.dataset.judul || 'buku ini';
        const btnHapus = formHapus.querySelector('button[type="submit"]');

        function jalankanHapus() {
          sedangHapus = true;
          if (btnHapus) {
            btnHapus.disabled = true;
            btnHapus.innerHTML = '<i class="bi bi-hourglass-split"></i>';
          }
          formHapus.submit();
        }

        if (typeof Swal !== 'undefined') {
          e.preventDefault();
          Swal.fire({
            title: 'Hapus buku?',
            text: 'Buku "' + judul + '" akan dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#c0392b',
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
          }).then(function (res) {
            if (res.isConfirmed) {
              jalankanHapus();
            }
          });
          return;
        }

        if (!window.confirm('Hapus buku "' + judul + '"?')) {
          e.preventDefault();
          return;
        }

        sedangHapus = true;
        if (btnHapus) {
          btnHapus.disabled = true;
          btnHapus.innerHTML = '<i class="bi bi-hourglass-split"></i>';
        }
      });
    });
  }

  bindHapusBuku();

  if (!formFilter || !inputCari || !panelWrap) return;

  let timer = null;
  let activeController = null;

  function toggleResetButton() {
    if (!btnReset) return;
    btnReset.style.display = inputCari.value.trim().length > 0 ? '' : 'none';
  }

  function filterLokalSaja() {
    const keyword = inputCari.value.trim().toLowerCase();
    const rows = panelWrap.querySelectorAll('tbody tr[data-buku-search]');
    rows.forEach(function (tr) {
      const hay = tr.getAttribute('data-buku-search') || '';
      tr.style.display = !keyword || hay.includes(keyword) ? '' : 'none';
    });
  }

  function jalankanFilterServer() {
    toggleResetButton();
    filterLokalSaja();

    const params = new URLSearchParams();
    params.set('tab', 'buku');
    const qVal = inputCari.value.trim();
    if (qVal !== '') {
      params.set('q', qVal);
    }

    const baseUrl = formFilter.getAttribute('action') || window.location.pathname;
    const fullUrl = baseUrl + '?' + params.toString();

    window.history.replaceState({}, '', fullUrl);

    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    fetch(fullUrl, {
      method: 'GET',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      signal: activeController.signal
    })
      .then(function (res) {
        if (!res.ok) throw new Error('Network error');
        return res.json();
      })
      .then(function (data) {
        if (data && typeof data.html === 'string') {
          panelWrap.innerHTML = data.html;
          bindHapusBuku();
          filterLokalSaja();
        }
      })
      .catch(function (err) {
        if (err.name === 'AbortError') return;
      });
  }

  inputCari.addEventListener('input', function () {
    toggleResetButton();
    filterLokalSaja();
    clearTimeout(timer);
    timer = setTimeout(jalankanFilterServer, 200);
  });

    formFilter.addEventListener('submit', function (e) {
    e.preventDefault();
    clearTimeout(timer);
    jalankanFilterServer();
  });

  if (btnReset) {
    btnReset.addEventListener('click', function (e) {
      e.preventDefault();
      inputCari.value = '';
      clearTimeout(timer);
      jalankanFilterServer();
    });
  }
})();
</script>
@endpush
