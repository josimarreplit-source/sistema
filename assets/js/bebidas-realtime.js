// Métodos adicionais para atualização em tempo real

BeverageSystem.prototype.urlBase64ToUint8Array = function(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding)
        .replace(/\-/g, '+')
        .replace(/_/g, '/');
    
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
};

BeverageSystem.prototype.sendSubscriptionToServer = async function(subscription) {
    try {
        await fetch('/api/push-subscription', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(subscription),
        });
    } catch (error) {
        console.error('Erro ao enviar inscrição para o servidor:', error);
    }
};

BeverageSystem.prototype.checkForUpdates = async function() {
    try {
        this.updateConnectionStatus('syncing');
        
        const response = await this.fetchWithTimeout('/api/bebidas.php?action=check_updates&last_update=' + (this.lastUpdate?.getTime() || 0), {
            timeout: 5000
        });
        
        if (response.ok) {
            const data = await response.json();
            if (data.has_updates) {
                this.showNotification('Novas atualizações disponíveis', 'info');
                await this.loadBeverages();
                await this.loadCurrentCart();
                this.lastUpdate = new Date();
            }
        }
        
        this.updateConnectionStatus('online');
    } catch (error) {
        console.log('Erro ao verificar atualizações:', error);
        this.updateConnectionStatus('offline');
    }
};

BeverageSystem.prototype.handleRealTimeUpdate = function(data) {
    if (data.type === 'beverage_update') {
        this.showNotification('Bebida atualizada: ' + data.beverage_name, 'info');
        this.loadBeverages();
    } else if (data.type === 'cart_update') {
        this.showNotification('Carrinho atualizado', 'info');
        this.loadCurrentCart();
    } else if (data.type === 'price_change') {
        this.showNotification('Preço atualizado: ' + data.beverage_name, 'warning');
        this.loadBeverages();
    }
    
    this.lastUpdate = new Date();
};