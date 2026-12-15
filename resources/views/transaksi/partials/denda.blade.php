{{-- ===================== DENDA ===================== --}}
<div class="ph">
  <div>
    <h2>Denda &amp; Pembayaran</h2>
    <p class="sub">Daftar denda karena keterlambatan, kerusakan, atau kehilangan buku. Centang beberapa denda untuk dilunasi sekaligus, atau bayar sebagian (cicil) per denda.</p>
  </div>
</div>

<div class="stats">
  <div class="stat">
    <span>Belum lunas</span>
    <b>{{ $belumN }} denda</b>
  </div>
  <div class="stat">
    <span>Total sisa denda</span>
    <b>Rp {{ number_format($belumTotal, 0, ',', '.') }}</b>
  </div>
</div>

<form class="bar" method="get" action="{{ route('transaksi') }}">
  <input type="hidden" name="tab" value="denda">

  <div class="f">
    <label for="filter-anggota">Filter anggota</label>
    <select id="filter-anggota" name="anggota">
      <option value="">Semua anggota</option>
      @foreach($anggota as $a)
        <option value="{{ $a->id }}" @selected((string) request('anggota') === (string) $a->id)>
          {{ $a->no_kartu_member }} — {{ $a->user?->nama ?? '-' }}
        </option>
      @endforeach
    </select>
  </div>

  <div class="f" style="max-width:180px;min-width:150px">
    <label for="filter-status">Status denda</label>
    <select id="filter-status" name="status">
      <option value="">Semua</option>
      <option value="Belum Bayar" @selected(request('status') === 'Belum Bayar')>Belum Bayar</option>
      <option value="Sebagian" @selected(request('status') === 'Sebagian')>Sebagian</option>
      <option value="Lunas" @selected(request('status') === 'Lunas')>Lunas</option>
    </select>
  </div>

  <button type="submit" class="btn sec">Filter</button>

  @if(request()->filled('anggota') || request()->filled('status'))
    <a class="btn sec" href="{{ route('transaksi', ['tab' => 'denda']) }}">Reset</a>
  @endif
</form>

@if($rows->isEmpty())
  <div class="panel flush">
    <div class="empty">Belum ada denda.</div>
  </div>
@else
  @php
    $jenisBadge  = ['Terlambat' => 'warn', 'Rusak' => 'bad', 'Hilang' => 'bad'];
    $statusBadge = ['Lunas' => 'ok', 'Sebagian' => 'warn', 'Belum Bayar' => 'bad'];
  @endphp

  <form id="form-denda" method="post" action="{{ route('transaksi.denda.bayar-banyak') }}">
    @csrf
    <div class="panel flush">
      <div class="tw">
        <table>
          <thead>
            <tr>
              <th style="width:44px">
                <input type="checkbox" id="dn-semua" aria-label="Pilih semua yang belum lunas">
              </th>
              <th>Anggota</th>
              <th>Buku</th>
              <th>Jenis</th>
              <th>Total denda</th>
              <th>Dibayar</th>
              <th>Sisa</th>
              <th>Status</th>
              <th class="acts">Bayar sebagian</th>
            </tr>
          </thead>
          <tbody>
            @foreach($rows as $d)
              @php
                $memberD = $d->detailPengembalian?->pengembalian?->peminjaman?->member;
                $bukuD   = $d->detailPengembalian?->detailPeminjaman?->eksemplar?->buku;
                $sisaInt = (int) $d->sisa;
              @endphp
              <tr>
                <td>
                  <input
                    type="checkbox"
                    class="dn-cek"
                    name="ids[]"
                    value="{{ $d->id }}"
                    data-sisa="{{ $sisaInt }}"
                    @disabled($d->status_pembayaran === 'Lunas')
                    aria-label="Pilih denda {{ $d->jenis_denda }}"
                  >
                </td>
                <td>
                  <b>{{ $memberD?->user?->nama ?? '-' }}</b><br>
                  <small>{{ $memberD?->no_kartu_member ?? '-' }}</small>
                </td>
                <td>{{ $bukuD?->judul ?? '-' }}</td>
                <td>
                  <span class="badge {{ $jenisBadge[$d->jenis_denda] ?? '' }}">
                    {{ $d->jenis_denda }}
                  </span>
                  @if($d->keterangan)
                    <br><small>{{ $d->keterangan }}</small>
                  @endif
                </td>
                <td>Rp {{ number_format($d->jumlah_denda, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($d->jumlah_dibayar, 0, ',', '.') }}</td>
                <td><b>Rp {{ number_format($d->sisa, 0, ',', '.') }}</b></td>
                <td>
                  <span class="badge {{ $statusBadge[$d->status_pembayaran] ?? '' }}">
                    {{ $d->status_pembayaran }}
                  </span>
                </td>
                <td class="acts">
                  @if($d->status_pembayaran !== 'Lunas' && $sisaInt > 0)
                    <div class="pay">
                      <input
                        type="number"
                        class="cicil-nominal"
                        min="1"
                        max="{{ $sisaInt }}"
                        placeholder="Nominal"
                        aria-label="Nominal cicilan denda"
                      >
                      <button
                        type="button"
                        class="btn sm sec btn-cicil"
                        data-url="{{ route('transaksi.denda.bayar', $d) }}"
                      >
                        Bayar
                      </button>
                    </div>
                  @else
                    —
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="selbar">
        <div>
          <span id="dn-info" class="muted">Centang denda yang ingin dilunasi sekaligus.</span>
        </div>
        <button type="submit" class="btn" id="dn-btn" disabled>
          Lunasi terpilih (<span id="dn-tot">Rp 0</span>)
        </button>
      </div>

      <div class="pg">
        {{ $rows->withQueryString()->links() }}
      </div>
    </div>
  </form>

  {{-- Form tersembunyi khusus bayar sebagian agar tidak bersarang dengan #form-denda --}}
  <form id="form-cicil" method="post" style="display:none;">
    @csrf
    <input type="hidden" name="jumlah" id="cicil-jumlah">
  </form>

  @push('scripts')
  <script>
    (function () {
      var form = document.getElementById('form-denda');
      if (!form) return;

      var dns = form.querySelector('#dn-semua');
      var ceks = Array.prototype.slice.call(form.querySelectorAll('.dn-cek:not([disabled])'));
      var totEl = document.getElementById('dn-tot');
      var btnEl = document.getElementById('dn-btn');
      var infoEl = document.getElementById('dn-info');

      function rupiah(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
      }

      function hitung() {
        var n = 0;
        var tot = 0;

        ceks.forEach(function (c) {
          if (c.checked) {
            n++;
            tot += parseInt(c.dataset.sisa, 10) || 0;
          }
        });

        totEl.textContent = rupiah(tot);
        btnEl.disabled = (n === 0);
        infoEl.textContent = n > 0
          ? n + ' denda terpilih (total ' + rupiah(tot) + ')'
          : 'Centang denda yang ingin dilunasi sekaligus.';
      }

      if (dns) {
        dns.addEventListener('change', function () {
          ceks.forEach(function (c) {
            c.checked = dns.checked;
          });
          hitung();
        });
      }

      ceks.forEach(function (c) {
        c.addEventListener('change', function () {
          if (dns) {
            dns.checked = ceks.length > 0 && ceks.every(function (x) {
              return x.checked;
            });
          }
          hitung();
        });
      });

      var formCicil = document.getElementById('form-cicil');
      var inputCicil = document.getElementById('cicil-jumlah');

      form.querySelectorAll('.btn-cicil').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var row = btn.closest('tr');
          var inp = row ? row.querySelector('.cicil-nominal') : null;
          if (!inp) return;

          var val = parseInt(inp.value, 10);
          var min = parseInt(inp.min, 10) || 1;
          var max = parseInt(inp.max, 10) || val;

          if (!val || val < min) {
            inp.focus();
            alert('Masukkan nominal minimal ' + rupiah(min) + '.');
            return;
          }
          if (val > max) {
            inp.focus();
            alert('Nominal tidak boleh melebihi sisa denda (' + rupiah(max) + ').');
            return;
          }

          formCicil.action = btn.dataset.url;
          inputCicil.value = val;
          formCicil.submit();
        });
      });

      hitung();
    })();
  </script>
  @endpush
@endif