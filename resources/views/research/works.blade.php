<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Trabalhos de pesquisa
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="GET" action="{{ route('research.works') }}" class="flex flex-col gap-4 md:flex-row md:items-end">
                        <div class="flex-1">
                            <label for="q" class="block text-sm font-medium text-gray-700">Buscar por título, nome ou palavra-chave</label>
                            <input id="q" name="q" type="text" value="{{ old('q', $query) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Ex.: TCC, artigo, dissertação">
                        </div>

                        <div class="w-full md:w-48">
                            <label for="folder" class="block text-sm font-medium text-gray-700">Pasta</label>
                            <select id="folder" name="folder" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="Documents" {{ $folder === 'Documents' ? 'selected' : '' }}>Documents</option>
                                <option value="" {{ $folder === '' ? 'selected' : '' }}>Raiz</option>
                            </select>
                        </div>

                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-white hover:bg-indigo-700">
                            Buscar
                        </button>
                    </form>

                    <div class="mt-8">
                        <h3 class="text-lg font-semibold text-gray-900">Resultados da busca</h3>

                        @if ($query === '')
                            <p class="mt-4 text-sm text-gray-600">Informe um termo para consultar os trabalhos armazenados no drive.</p>
                        @elseif (empty($results))
                            <p class="mt-4 text-sm text-gray-600">Nenhum resultado encontrado para "{{ $query }}".</p>
                        @else
                            <ul class="mt-4 divide-y divide-gray-200">
                                @foreach ($results as $item)
                                    <li class="py-3 flex items-center justify-between">
                                        <div>
                                            <p class="font-medium text-gray-900">{{ $item['name'] }}</p>
                                            <p class="text-sm text-gray-500">{{ $item['path'] }}</p>
                                        </div>
                                        <span class="text-xs uppercase tracking-wide rounded-full bg-gray-100 px-2 py-1 text-gray-600">
                                            {{ $item['type'] }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
