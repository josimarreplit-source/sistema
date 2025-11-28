let aniversariantes = [];
let currentStatus = 'pendente';

// Carregar aniversariantes ao iniciar
document.addEventListener('DOMContentLoaded', function() {
    carregarAniversariantes();
    configurarEventListeners();
});

function configurarEventListeners() {
    // Filtros de status
    document.querySelectorAll('[data-status]').forEach(btn => {
        btn.addEventListener('click', function() {
            currentStatus = this.dataset.status;
            atualizarFiltrosAtivos();
            carregarAniversariantes();
        });
    });

    // Modal de visualização
    document.getElementById('modalVisualizar').addEventListener('hidden.bs.modal', function() {
        document.getElementById('documentoPreview').innerHTML = '';
    });
}

function atualizarFiltrosAtivos() {
    document.querySelectorAll('[data-status]').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.status === currentStatus);
    });
}

function carregarAniversariantes() {
    fetch(`/admin/api/aniversariantes.php?action=listar&status=${currentStatus}`)
        .then(response => response.json())
        .then(data => {
            if (data.sucesso) {
                aniversariantes = data.aniversariantes;
                renderizarAniversariantes();
            } else {
                mostrarErro('Erro ao carregar aniversariantes: ' + data.erro);
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            mostrarErro('Erro ao conectar com o servidor');
        });
}

function renderizarAniversariantes() {
    const container = document.getElementById('aniversariantesContainer');
    
    if (aniversariantes.length === 0) {
        container.innerHTML = `
            <div class="col-12">
                <div class="empty-state">
                    <i class="fas fa-birthday-cake"></i>
                    <h4>Nenhum aniversariante ${currentStatus}</h4>
                    <p>Não há solicitações de aniversário ${currentStatus} no momento.</p>
                </div>
            </div>
        `;
        return;
    }

    container.innerHTML = aniversariantes.map(aniversariante => `
        <div class="col-md-6 col-lg-4">
            <div class="card aniversariante-card">
                <div class="card-header">
                    <h5 class="card-title">${aniversariante.usuario_nome}</h5>
                    <span class="badge status-${getStatusClass(aniversariante.verificado)}">
                        ${getStatusText(aniversariante.verificado)}
                    </span>
                </div>
                <div class="card-body">
                    <p><strong>Email:</strong> ${aniversariante.usuario_email}</p>
                    <p><strong>Telefone:</strong> ${aniversariante.usuario_telefone}</p>
                    <p><strong>Data Nasc.:</strong> ${aniversariante.data_nascimento_formatada}</p>
                    <p><strong>Solicitado em:</strong> ${formatarData(aniversariante.criado_em)}</p>
                    
                    ${aniversariante.foto_documento ? `
                        <div class="document-preview">
                            <img src="/uploads/documentos/${aniversariante.foto_documento}" alt="Documento" class="img-thumbnail" style="max-width: 100px;">
                        </div>
                    ` : ''}
                </div>
                <div class="card-footer">
                    ${renderizarAcoes(aniversariante)}
                </div>
            </div>
        </div>
    `).join('');
}

function renderizarAcoes(aniversariante) {
    if (aniversariante.verificado == 0) {
        return `
            <div class="btn-group w-100" role="group">
                <button class="btn btn-success btn-sm" onclick="aprovarAniversariante(${aniversariante.id})">
                    <i class="fas fa-check"></i> Aprovar
                </button>
                <button class="btn btn-danger btn-sm" onclick="rejeitarAniversariante(${aniversariante.id})">
                    <i class="fas fa-times"></i> Rejeitar
                </button>
                <button class="btn btn-info btn-sm" onclick="visualizarDocumento(${aniversariante.id})">
                    <i class="fas fa-eye"></i> Ver Doc.
                </button>
            </div>
        `;
    } else if (aniversariante.verificado == 1) {
        return `
            <div class="text-center">
                <span class="text-success">
                    <i class="fas fa-check-circle"></i> Aprovado em ${formatarData(aniversariante.verificado_em)}
                </span>
            </div>
        `;
    } else {
        return `
            <div class="text-center">
                <span class="text-danger">
                    <i class="fas fa-times-circle"></i> Rejeitado
                </span>
                ${aniversariante.motivo_rejeicao ? `<br><small class="text-muted">${aniversariante.motivo_rejeicao}</small>` : ''}
            </div>
        `;
    }
}

function getStatusClass(verificado) {
    switch (verificado) {
        case 1: return 'success';
        case -1: return 'danger';
        default: return 'warning';
    }
}

function getStatusText(verificado) {
    switch (verificado) {
        case 1: return 'Aprovado';
        case -1: return 'Rejeitado';
        default: return 'Pendente';
    }
}

function formatarData(data) {
    return new Date(data).toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function aprovarAniversariante(id) {
    if (!confirm('Tem certeza que deseja aprovar este aniversariante?')) return;
    
    fetch('/admin/api/aniversariantes.php?action=aprovar', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ id: id })
    })
    .then(response => response.json())
    .then(data => {
        if (data.sucesso) {
            mostrarSucesso('Aniversariante aprovado com sucesso!');
            carregarAniversariantes();
        } else {
            mostrarErro(data.erro || 'Erro ao aprovar aniversariante');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarErro('Erro ao conectar com o servidor');
    });
}

function rejeitarAniversariante(id) {
    const motivo = prompt('Motivo da rejeição (opcional):');
    if (motivo === null) return;
    
    fetch('/admin/api/aniversariantes.php?action=rejeitar', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ id: id, motivo: motivo })
    })
    .then(response => response.json())
    .then(data => {
        if (data.sucesso) {
            mostrarSucesso('Aniversariante rejeitado com sucesso!');
            carregarAniversariantes();
        } else {
            mostrarErro(data.erro || 'Erro ao rejeitar aniversariante');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarErro('Erro ao conectar com o servidor');
    });
}

function visualizarDocumento(id) {
    const aniversariante = aniversariantes.find(a => a.id === id);
    if (!aniversariante) return;
    
    const modal = new bootstrap.Modal(document.getElementById('modalVisualizar'));
    const preview = document.getElementById('documentoPreview');
    
    let html = `
        <h5>${aniversariante.usuario_nome}</h5>
        <p><strong>Data de Nascimento:</strong> ${aniversariante.data_nascimento_formatada}</p>
    `;
    
    if (aniversariante.foto_documento) {
        const extensao = aniversariante.foto_documento.split('.').pop().toLowerCase();
        if (extensao === 'pdf') {
            html += `<embed src="/uploads/documentos/${aniversariante.foto_documento}" type="application/pdf" width="100%" height="400px">`;
        } else {
            html += `<img src="/uploads/documentos/${aniversariante.foto_documento}" alt="Documento" class="img-fluid">`;
        }
    } else {
        html += '<p class="text-muted">Nenhum documento enviado.</p>';
    }
    
    preview.innerHTML = html;
    modal.show();
}

function mostrarSucesso(mensagem) {
    // Criar elemento de sucesso
    const alert = document.createElement('div');
    alert.className = 'alert alert-success alert-dismissible fade show position-fixed';
    alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alert.innerHTML = `
        <i class="fas fa-check-circle"></i> ${mensagem}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alert);
    
    setTimeout(() => alert.remove(), 5000);
}

function mostrarErro(mensagem) {
    // Criar elemento de erro
    const alert = document.createElement('div');
    alert.className = 'alert alert-danger alert-dismissible fade show position-fixed';
    alert.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alert.innerHTML = `
        <i class="fas fa-exclamation-triangle"></i> ${mensagem}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alert);
    
    setTimeout(() => alert.remove(), 5000);
}