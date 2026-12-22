<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold tracking-tight text-white">Kelola Program Studi</h2>
                <p class="mt-1 text-xs text-zinc-400">Master data program studi untuk pengelompokan leaderboard yang adil.</p>
            </div>
            <a href="{{ route('admin.prodis.create') }}"
               class="gpa-magnetic inline-flex items-center justify-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                + Tambah Prodi
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            @if ($prodis->isEmpty())
                <x-empty-state
                    title="Belum ada program studi"
                    description="Tambahkan program studi agar mahasiswa dapat memilih prodi dan tampil di leaderboard."
                >
                    <a href="{{ route('admin.prodis.create') }}"
                       class="inline-flex items-center rounded-full bg-[#9EFF4D] px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-[#060606] shadow-lime-sm transition hover:bg-[#B8FF78]">
                        Tambah Prodi Pertama
                    </a>
                </x-empty-state>
            @else
                <div class="gpa-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-white/10 text-sm">
                            <thead class="bg-white/[0.03]">
                                <tr>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">#</th>
                                    <th class="px-6 py-3.5 text-left text-[11px] font-bold uppercase tracking-wider text-zinc-400">Nama Program Studi</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Jumlah Mahasiswa</th>
                                    <th class="px-6 py-3.5 text-right text-[11px] font-bold uppercase tracking-wider text-zinc-400">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/[0.06]">
                                @foreach ($prodis as $index => $prodi)
                                    <tr class="transition hover:bg-white/[0.03]">
                                        <td class="whitespace-nowrap px-6 py-4 font-bold tabular-nums text-zinc-400">{{ $index + 1 }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 font-bold text-white">{{ $prodi->nama }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right font-bold tabular-nums text-[#9EFF4D]">
                                            {{ $prodi->users_count }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-semibold space-x-3">
                                            <a href="{{ route('admin.prodis.edit', $prodi) }}" class="text-zinc-300 hover:text-[#9EFF4D]">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.prodis.destroy', $prodi) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Hapus program studi {{ addslashes($prodi->nama) }}? Prodi mahasiswa terkait akan dikosongkan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-400 hover:text-rose-300">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
