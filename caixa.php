<?php
session_start();
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit();
}
$Logado = $_SESSION['Nome'];

// Busca todos os produtos com estoque
$sql_produtos = "SELECT id, nomeProduto, preco, quantidade_em_estoque, categoria_id FROM produtos WHERE quantidade_em_estoque > 0 ORDER BY nomeProduto ASC";
$result_produtos = $con->query($sql_produtos);
$produtos = [];
if ($result_produtos) {
    while($row = $result_produtos->fetch_assoc()) {
        $produtos[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Frente de Caixa - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        @keyframes flash-bg {
            0% { background-color: #dbeafe; }
            100% { background-color: transparent; }
        }
        .highlight-flash { animation: flash-bg 0.6s ease-out; }
        .custom-scrollbar::-webkit-scrollbar { width: 5px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-100 h-screen flex flex-col overflow-hidden">

    <header class="bg-[#0f172a] text-white p-4 shadow-xl flex justify-between items-center z-10">
        <div class="flex items-center gap-4">
            <a href="index.php" class="bg-slate-800 p-2 rounded-lg hover:bg-slate-700 transition" title="Voltar ao Painel">
                <span class="material-icons text-white">arrow_back</span>
            </a>
            <div class="flex items-center gap-3">
                <img alt="ProOrder" height="35" src="imagens/logo-pro-order.png" width="35" class="rounded-lg"/>
                <div>
                    <h1 class="font-extrabold text-lg leading-none">Frente de Caixa</h1>
                    <span class="text-[10px] text-blue-400 uppercase tracking-widest font-bold">Operação de PDV</span>
                </div>
            </div>
        </div>
        
        <div class="flex items-center gap-4">
            <div class="text-right border-r border-slate-700 pr-4">
                <p class="text-xs text-slate-400">Operador Logado</p>
                <p class="text-sm font-bold text-white"><?php echo htmlspecialchars($Logado); ?></p>
            </div>
            <a href="logout.php" class="bg-red-500/10 hover:bg-red-500 text-red-500 hover:text-white p-2 rounded-lg transition duration-200">
                <span class="material-icons">logout</span>
            </a>
        </div>
    </header>

    <div class="flex-grow flex p-4 gap-4 overflow-hidden">
        
        <div class="w-3/5 flex flex-col bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-bold text-slate-800 flex items-center gap-2">
                    <span class="material-icons text-blue-600">grid_view</span>
                    Catálogo de Itens
                </h2>
                <div class="relative w-64">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 material-icons text-slate-400 text-sm">search</span>
                    <input type="text" id="searchInput" placeholder="Filtrar por nome..." 
                        class="w-full pl-9 pr-4 py-2 text-sm rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-50 outline-none transition">
                </div>
            </div>
            
            <div id="product-grid" class="p-6 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 overflow-y-auto custom-scrollbar bg-white">
                </div>
        </div>

        <div class="w-2/5 flex flex-col bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="p-5 bg-slate-900 text-white flex justify-between items-center">
                <h2 class="font-bold flex items-center gap-2">
                    <span class="material-icons text-blue-400">shopping_cart</span>
                    Carrinho de Venda
                </h2>
                <span id="cart-count" class="bg-blue-600 text-[10px] px-2 py-1 rounded-full font-bold">0 ITENS</span>
            </div>

            <div id="cart-items" class="flex-grow p-4 space-y-3 overflow-y-auto custom-scrollbar bg-slate-50/50">
                </div>

            <div class="p-6 border-t border-slate-200 bg-white space-y-6">
                <div class="space-y-2">
                    <div class="flex justify-between text-slate-500 text-sm">
                        <span>Subtotal</span>
                        <span id="subtotal">R$ 0,00</span>
                    </div>
                    <div class="flex justify-between items-center font-black text-3xl text-slate-900">
                        <span>TOTAL</span>
                        <span id="cart-total" class="text-blue-600">R$ 0,00</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <button id="cancel-sale-btn" class="flex items-center justify-center gap-2 font-bold py-4 px-4 rounded-xl transition bg-slate-100 hover:bg-red-50 text-slate-500 hover:text-red-600 border border-slate-200">
                        <span class="material-icons text-sm">delete_sweep</span>
                        Limpar
                    </button>
                    <button id="finish-sale-btn" class="flex justify-center items-center gap-2 font-bold py-4 px-4 rounded-xl transition bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-200 active:scale-95">
                        <span class="material-icons">payments</span>
                        Pagar Agora
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
    const allProducts = <?php echo json_encode($produtos); ?>;
    let cart = [];
    let lastTouchedProductId = null;

    const productGrid = document.getElementById('product-grid');
    const searchInput = document.getElementById('searchInput');
    const cartItemsContainer = document.getElementById('cart-items');
    const cartTotalElement = document.getElementById('cart-total');
    const cartCountElement = document.getElementById('cart-count');
    const finishSaleBtn = document.getElementById('finish-sale-btn');
    const cancelSaleBtn = document.getElementById('cancel-sale-btn');

    const Toast = Swal.mixin({
        toast: true, position: 'top-end', showConfirmButton: false, timer: 2000,
    });

    function renderProducts(productsToRender) {
        productGrid.innerHTML = '';
        if (productsToRender.length === 0) {
            productGrid.innerHTML = '<div class="col-span-full py-20 text-center text-slate-400"><span class="material-icons text-5xl block mb-2">search_off</span>Nenhum produto encontrado.</div>';
            return;
        }
        productsToRender.forEach(product => {
            const itemInCart = cart.find(item => item.id == product.id);
            const currentQuantityInCart = itemInCart ? itemInCart.quantity : 0;
            const isStockLimitReached = currentQuantityInCart >= product.quantidade_em_estoque;
            
            const card = document.createElement('div');
            card.className = `group p-4 bg-white rounded-2xl border-2 transition-all duration-200 flex flex-col justify-between text-center 
                ${isStockLimitReached ? 'border-slate-100 opacity-50 cursor-not-allowed' : 'border-slate-100 cursor-pointer hover:border-blue-500 hover:shadow-xl hover:shadow-blue-50'}`;
            
            if (!isStockLimitReached) {
                card.onclick = () => addToCart(product.id);
            }

            card.innerHTML = `
                <div>
                    <p class="font-bold text-slate-800 mb-1 truncate">${product.nomeProduto}</p>
                    <p class="text-blue-600 font-black">R$ ${parseFloat(product.preco).toFixed(2)}</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-50">
                    <p class="text-[10px] ${isStockLimitReached ? 'text-red-500 font-bold uppercase' : 'text-slate-400'}">
                        ${isStockLimitReached ? 'Sem Estoque' : 'Estoque: ' + product.quantidade_em_estoque}
                    </p>
                </div>
            `;
            productGrid.appendChild(card);
        });
    }
    
    function renderCart() {
        if (cart.length === 0) {
            cartItemsContainer.innerHTML = `
                <div class="flex flex-col items-center justify-center h-full text-slate-300">
                    <span class="material-icons text-6xl mb-2">shopping_basket</span>
                    <p class="font-medium">Carrinho Vazio</p>
                </div>`;
            cartTotalElement.textContent = 'R$ 0,00';
            cartCountElement.textContent = '0 ITENS';
            return;
        }

        let total = 0;
        cartItemsContainer.innerHTML = '';
        
        cart.forEach((item, index) => {
            const productInfo = allProducts.find(p => p.id == item.id);
            const isStockLimitReached = item.quantity >= productInfo.quantidade_em_estoque;
            const itemTotal = item.price * item.quantity;
            total += itemTotal;

            const cartItemDiv = document.createElement('div');
            cartItemDiv.id = `cart-item-${item.id}`;
            cartItemDiv.className = `flex flex-col gap-2 bg-white p-4 rounded-xl border border-slate-200 transition-all shadow-sm`;
            
            cartItemDiv.innerHTML = `
                <div class="flex justify-between items-start">
                    <span class="font-bold text-slate-800">${item.name}</span>
                    <span class="font-black text-slate-900">R$ ${itemTotal.toFixed(2)}</span>
                </div>
                <div class="flex justify-between items-center">
                    <p class="text-xs text-slate-400">R$ ${item.price.toFixed(2)} cada</p>
                    <div class="flex items-center gap-3 bg-slate-100 p-1 rounded-lg">
                        <button onclick="updateQuantity(${index}, -1)" class="w-8 h-8 rounded-md bg-white hover:bg-red-50 hover:text-red-600 shadow-sm transition flex items-center justify-center font-bold">-</button>
                        <span class="font-bold text-sm w-4 text-center">${item.quantity}</span>
                        <button onclick="updateQuantity(${index}, 1)" class="w-8 h-8 rounded-md bg-white hover:bg-blue-50 hover:text-blue-600 shadow-sm transition flex items-center justify-center font-bold" ${isStockLimitReached ? 'disabled opacity-30' : ''}>+</button>
                    </div>
                </div>
            `;
            cartItemsContainer.appendChild(cartItemDiv);
        });
        
        cartTotalElement.textContent = `R$ ${total.toFixed(2)}`;
        cartCountElement.textContent = `${cart.length} ITENS`;
        
        if (lastTouchedProductId) {
            const el = document.getElementById(`cart-item-${lastTouchedProductId}`);
            if (el) el.classList.add('highlight-flash');
            lastTouchedProductId = null;
        }
    }

    function addToCart(productId) {
        lastTouchedProductId = productId;
        const product = allProducts.find(p => p.id == productId);
        const cartItem = cart.find(item => item.id == productId);
        const currentQty = cartItem ? cartItem.quantity : 0;

        if (currentQty >= product.quantidade_em_estoque) {
            Toast.fire({ icon: 'error', title: 'Limite de estoque atingido!' });
            return;
        }

        if (cartItem) cartItem.quantity++;
        else cart.push({ id: product.id, name: product.nomeProduto, price: parseFloat(product.preco), quantity: 1 });
        
        renderCart();
        renderProducts(allProducts.filter(p => p.nomeProduto.toLowerCase().includes(searchInput.value.toLowerCase())));
    }

    function updateQuantity(index, change) {
        const item = cart[index];
        const productInfo = allProducts.find(p => p.id == item.id);
        lastTouchedProductId = item.id;

        if (change > 0 && item.quantity >= productInfo.quantidade_em_estoque) {
            Toast.fire({ icon: 'error', title: 'Limite de estoque atingido!' });
            return;
        }

        item.quantity += change;
        if (item.quantity <= 0) cart.splice(index, 1);
        
        renderCart();
        renderProducts(allProducts.filter(p => p.nomeProduto.toLowerCase().includes(searchInput.value.toLowerCase())));
    }

    searchInput.addEventListener('input', (e) => {
        const term = e.target.value.toLowerCase();
        renderProducts(allProducts.filter(p => p.nomeProduto.toLowerCase().includes(term)));
    });

    cancelSaleBtn.addEventListener('click', () => {
        if (cart.length === 0) return;
        Swal.fire({
            title: 'Limpar Carrinho?', text: "Deseja remover todos os itens desta venda?", icon: 'warning',
            showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'Sim, limpar!',
            cancelButtonText: 'Manter itens'
        }).then((res) => {
            if (res.isConfirmed) { cart = []; renderCart(); renderProducts(allProducts); }
        });
    });

    finishSaleBtn.addEventListener('click', async () => {
        if (cart.length === 0) {
            Swal.fire('Carrinho Vazio!', 'Adicione produtos para vender.', 'error');
            return;
        }
        const { isConfirmed } = await Swal.fire({
            title: 'Finalizar Pagamento?', text: `Total: ${cartTotalElement.textContent}`, 
            icon: 'question', showCancelButton: true,
            confirmButtonColor: '#2563eb', confirmButtonText: 'Confirmar Venda', cancelButtonText: 'Voltar'
        });
        
        if (isConfirmed) {
            try {
                const response = await fetch('finalizar_venda_caixa.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(cart)
                });
                const result = await response.json();
                if (result.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Venda Concluída!', text: result.message, confirmButtonColor: '#2563eb' });
                    cart = []; renderCart(); renderProducts(allProducts);
                } else { Swal.fire('Erro!', result.message, 'error'); }
            } catch (e) { Swal.fire('Erro!', 'Falha ao processar venda no servidor.', 'error'); }
        }
    });

    renderProducts(allProducts);
    renderCart();
    </script>
</body>
</html>