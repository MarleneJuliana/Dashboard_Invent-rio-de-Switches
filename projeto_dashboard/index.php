<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard - Inventário de Switches</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet" />
  <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet" />
  <style>
    body {
      background: #f8f9fa;
    }

    .card-kpi {
      min-height: 80px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    #chartmarca, #chartModelsColumns {
      max-height: 400px;
    }

    .filter-chip {
      display: inline-block;
      background: #e9ecef;
      padding: 4px 12px;
      border-radius: 20px;
      margin: 2px;
      font-size: 0.875rem;
      cursor: pointer;
      transition: all 0.2s;
    }

    .filter-chip:hover {
      background: #dee2e6;
    }

    .filter-chip.active {
      background: #0d6efd;
      color: white;
    }

    .quick-filters {
      max-height: 200px;
      overflow-y: auto;
    }
    #btnClearFilters {
      background-color: #e9ecef;
      color: #212529;
      border-color: #dee2e6;
      margin-left: auto;
    }

    #btnClearFilters:hover {
      background-color: #dee2e6;
      border-color: #ced4da;
    }
    .filter-header {
      font-size: 0.85rem;
    }
  </style>
</head>

<body class="p-4">
  <div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h1 class="h4 mb-0">Inventário de Switches</h1>
    </div>

    <div id="kpis" class="row g-3 mb-4"></div>

    <div class="row mb-4">
      <div class="col-lg-6">
        <div class="card p-3">
          <h6>Quantidade por Marca</h6>
          <canvas id="chartmarca"></canvas>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card p-3">
          <h6>Quantidade por Modelo </h6>
          <canvas id="chartModelsColumns"></canvas>
        </div>
      </div>
    </div>

    <div class="row mb-4">
  <div class="col-lg-12">
    <div class="card p-3">
      <h6>Filtros Rápidos</h6>
          <div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <button id="btnClearFilters" class="btn btn-sm">Limpar Filtros</button>
            </div>
            <div class="row mt-2">
              <div class="col-md-6">
                <input type="text" id="marcaSearch" class="form-control mb-2" placeholder="Digite uma marca...">
              </div>
              <div class="col-md-6">
                <input type="text" id="modelSearch" class="form-control mb-2" placeholder="Digite um modelo...">
              </div>
            </div>
            <div id="quickFilters" class="quick-filters"></div>
      </div>
    </div>
  </div>
</div>

  <div class="card p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 class="mb-0">Lista de Switches</h6>
      <div id="activeFilters" class="d-flex flex-wrap"></div>
    </div>
    <table id="tableSwitches" class="display table table-striped" style="width:100%"></table>
  </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
  let currentmarcaFilter = '';
  let currentModelFilter = '';
  let marcaSearchFilter = '';
  let modelSearchFilter = '';
  let marcaData = [];
  let modelsData = [];

  
  function loadKPIs() {
    fetch('api/kpis.php')
      .then(r => r.json())
      .then(k => {
        const html = `
          <div class="col-6 col-md-3"><div class="card card-kpi p-3"><div><small class="text-muted">Total</small><div class="h5 mb-0">${k.total.toLocaleString()}</div></div></div></div>
          <div class="col-6 col-md-3"><div class="card card-kpi p-3"><div><small class="text-muted">Top marca</small><div class="h6 mb-0">${k.top_marca || '-'}</div></div></div></div>
          <div class="col-6 col-md-3"><div class="card card-kpi p-3"><div><small class="text-muted">Primeiro registro</small><div class="h6 mb-0">${k.first || '-'}</div></div></div></div>
          <div class="col-6 col-md-3"><div class="card card-kpi p-3"><div><small class="text-muted">Último registro</small><div class="h6 mb-0">${k.last || '-'}</div></div></div></div>
        `;
        document.getElementById('kpis').innerHTML = html;
      })
      .catch(e => console.error('Erro ao carregar KPIs:', e));
  }

    function loadmarcaChart() {
    fetch('api/marca.php')
      .then(r => r.json())
      .then(data => {
      marcaData = Array.isArray(data) ? data : [];
      const labels = marcaData.map(x => x.MARCA || '(vazio)');
      const values = marcaData.map(x => parseInt(x.qtd));
      const percentuals = marcaData.map(x => parseFloat(x.percentual || 0));

        new Chart(document.getElementById('chartmarca'), {
          type: 'pie',
          data: {
          labels: labels,
          datasets: [{
            label: 'Quantidade',
            data: values,
            backgroundColor: [
              '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40',
              '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
            ]
            }]
          },
            options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: (event, elements) => {
              if (elements.length > 0) {
                const index = elements[0].index;
                const marca = labels[index];
                filterBymarca(marca);
              }
            },
            plugins: {
              tooltip: {
                callbacks: {
                  label: function(context) {
                    const label = context.label || '';
                    const value = context.parsed;
                    const percentage = percentuals[context.dataIndex];
                    return `${label}: ${value} (${percentage}%)`;
                  }
                }
              }
            }
          }
        });

      createQuickFilters(); 
      })
      .catch(e => console.error('Erro ao carregar gráfico de marcas:', e));
  }

  function loadModelsChart() {
    console.log('Iniciando loadModelsChart');
    fetch('api/models.php')
      .then(r => {
        console.log('Status da resposta:', r.status);
        return r.json();
      })
      .then(data => {
        console.log('Dados recebidos:', data);
        modelsData = Array.isArray(data) ? data : [];
        const labels = modelsData.map(x => x.MODELO || '(vazio)');
        const values = modelsData.map(x => parseInt(x.qtd || 0));
        const percentuals = modelsData.map(x => parseFloat(x.percentual || 0));
        console.log('Labels:', labels);
        console.log('Values:', values);
        console.log('Percentuals:', percentuals);

      const canvas = document.getElementById('chartModelsColumns');
        console.log('Canvas encontrado:', canvas);
        new Chart(canvas, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [{
              label: 'Quantidade (%)',
              data: percentuals,
              backgroundColor: [
                '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40',
                '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0'
              ],
              borderColor: [
                '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40',
                '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0'
              ],
              borderWidth: 1
            }]
          },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: (event, elements) => {
              if (elements.length > 0) {
                const index = elements[0].index;
                const model = labels[index];
                filterByModel(model);
              }
            },
          scales: {
            y: {
              beginAtZero: true,
              max: 100,
              ticks: {
                callback: function(value) {
                  return value + '%';
                }
              }
            }
          },
          plugins: {
            tooltip: {
              callbacks: {
                label: function(context) {
                  const label = context.label || '';
                  const percentage = context.parsed.y;
                  const quantity = values[context.dataIndex];
                  return `${label}: ${quantity} unidades (${percentage}%)`;
                }
              }
            }
          }
        }
      });
      console.log('Gráfico criado');
        createQuickFilters(); 
      })
    .catch(e => console.error('Erro ao carregar gráfico de modelos:', e));
  }


  function createQuickFilters() {
    const container = document.getElementById('quickFilters');
    let html = `
      <div class="mb-2">
        <strong>Marcas:</strong><br>
        <span class="filter-chip marca-chip" data-marca="">Todas</span>
    `;
    marcaData.forEach(marca => {
      const marcaName = marca.MARCA || '(vazio)';
      const percentual = marca.percentual || 0;
      html += `<span class="filter-chip marca-chip" data-marca="${marcaName}">${marcaName} (${marca.qtd} - ${percentual}%)</span>`;
    });
    html += `</div><div><strong>Modelos:</strong><br>
      <span class="filter-chip model-chip" data-model="">Todos</span>`;
    modelsData.forEach(model => {
      const modelName = model.MODELO || '(vazio)';
      const percentual = model.percentual || 0;
      html += `<span class="filter-chip model-chip" data-model="${modelName}">${modelName} (${model.qtd} - ${percentual}%)</span>`;
    });
    html += '</div>';

    container.innerHTML = html;

    
    container.querySelectorAll('.marca-chip').forEach(chip => {
      chip.addEventListener('click', function () {
        const marca = this.dataset.marca;
        filterBymarca(marca);
      });
    });

    
    container.querySelectorAll('.model-chip').forEach(chip => {
      chip.addEventListener('click', function () {
        const model = this.dataset.model;
        filterByModel(model);
      });
    });
  }

  function filterBymarca(marca) {
    currentmarcaFilter = marca;
    marcaSearchFilter = $('#marcaSearch').val();

    document.querySelectorAll('#quickFilters .marca-chip').forEach(chip => {
      chip.classList.remove('active');
      if (chip.dataset.marca === marca) {
        chip.classList.add('active');
      }
    });

    updateActiveFilters();
    table.ajax.reload();
  }

  function filterByModel(model) {
    currentModelFilter = model;
    modelSearchFilter = $('#modelSearch').val();

    document.querySelectorAll('#quickFilters .model-chip').forEach(chip => {
      chip.classList.remove('active');
      if (chip.dataset.model === model) {
        chip.classList.add('active');
      }
    });

    updateActiveFilters();
    table.ajax.reload();
  }
  function updateActiveFilters() {
    const container = document.getElementById('activeFilters');
    let html = '';

    if (marcaSearchFilter) {
      html += `<span class="badge bg-primary me-2">Busca Marca: ${marcaSearchFilter}</span>`;
    }
    if (currentmarcaFilter) {
      html += `<span class="badge bg-info me-2">Marca: ${currentmarcaFilter}</span>`;
    }
    if (modelSearchFilter) {
      html += `<span class="badge bg-success me-2">Busca Modelo: ${modelSearchFilter}</span>`;
    }
    if (currentModelFilter) {
      html += `<span class="badge bg-success me-2">Modelo: ${currentModelFilter}</span>`;
    }

    container.innerHTML = html;
  }

  var table = $('#tableSwitches').DataTable({
    serverSide: true,
    processing: true,
    searching: false,
    paging: true,
    lengthChange: false,
    ajax: {
      url: 'api/list.php',
      type: 'GET',
      data: function (d) {
        d.marca_filter = currentmarcaFilter;
        d.model_filter = currentModelFilter;
        d.marca_search = marcaSearchFilter;
        d.model_search = modelSearchFilter;
      },
      error: function (xhr, error, code) {
        console.error('Erro Ajax:', error);
        console.error('Código:', code);
        console.error('Resposta:', xhr.responseText);
        try {
          var response = JSON.parse(xhr.responseText);
          if (response.error) {
            alert('Erro: ' + response.error);
          }
        } catch (e) {
          alert('Erro de comunicação com o servidor. Verifique o console para mais detalhes.');
        }
      }
    },
    pageLength: 10,
    columns: [
      { title: 'Registro', data: 'REGISTRO', width: '80px' },
      { title: 'Data', data: 'DATA', width: '100px' },
      { title: 'Hora', data: 'HORA', width: '80px' },
      { title: 'Hostname', data: 'HOSTNAME' },
      { title: 'IP', data: 'IP_ADDRESS', width: '120px' },
      { title: 'MAC', data: 'MAC_ADDRESS', width: '140px' },
      { title: 'Marca', data: 'MARCA' },
      { title: 'Modelo', data: 'MODELO' },
      { title: 'Núm. Série', data: 'NUM_SERIE' },
      { title: 'Versão', data: 'VERSAO' },
      { title: 'Imobilizado', data: 'IMOBILIZADO' }
    ],
   language: {
    "decimal": "",
    "emptyTable": "Nenhum dado disponível na tabela",
    "info": "Exibindo _START_ a _END_ de _TOTAL_ registros",
    "infoEmpty": "Exibindo 0 a 0 de 0 registros",
    "infoFiltered": "(filtrado de _MAX_ registros no total)",
    "infoPostFix": "",
    "thousands": ".",
    "lengthMenu": "Exibir _MENU_ registros",
    "loadingRecords": "Carregando...",
    "processing": "Processando...",
    "search": "Buscar:",
    "zeroRecords": "Nenhum registro encontrado",
    "paginate": {
    "first": "Primeiro",
    "last": "Último",
    "next": "Próximo",
    "previous": "Anterior"
  },
  "aria": {
    "sortAscending": ": ativar para ordenar a coluna de forma ascendente",
    "sortDescending": ": ativar para ordenar a coluna de forma descendente"
  }
}
  });

  $('#marcaSearch').on('keypress', function (e) {
    if (e.key === 'Enter') {
      marcaSearchFilter = $(this).val();
      currentmarcaFilter = ''; 
      document.querySelectorAll('#quickFilters .marca-chip').forEach(chip => {
        chip.classList.remove('active');
        if (chip.dataset.marca === '') {
          chip.classList.add('active');
        }
      });
      updateActiveFilters();
      table.ajax.reload();
    }
  });

  $('#modelSearch').on('keypress', function (e) {
    if (e.key === 'Enter') {
      modelSearchFilter = $(this).val();
      currentModelFilter = ''; 
      document.querySelectorAll('#quickFilters .model-chip').forEach(chip => {
        chip.classList.remove('active');
        if (chip.dataset.model === '') {
          chip.classList.add('active');
        }
      });
      updateActiveFilters();
      table.ajax.reload();
    }
  });

  $('#btnClearFilters').on('click', function () {
    $('#marcaSearch').val('');
    $('#modelSearch').val('');
    marcaSearchFilter = '';
    modelSearchFilter = '';
    currentmarcaFilter = '';
    currentModelFilter = '';
    
    document.querySelectorAll('#quickFilters .marca-chip').forEach(chip => {
      chip.classList.remove('active');
      if (chip.dataset.marca === '') {
        chip.classList.add('active');
      }
    });
    
    document.querySelectorAll('#quickFilters .model-chip').forEach(chip => {
      chip.classList.remove('active');
      if (chip.dataset.model === '') {
        chip.classList.add('active');
      }
    });    
    updateActiveFilters();
    table.ajax.reload();
  });

  $(document).ready(function () {
    loadKPIs();
    loadmarcaChart();
    loadModelsChart();
  });
</script>
</body>

</html>
