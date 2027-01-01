<?php
	function OpenSSLHexKey(int $Length = 32):string{
		$Bytes = random_bytes((int) ceil($Length / 2));
		$Hash = substr(bin2hex($Bytes), 0, $Length);

		return $Hash;
	}

	$Configuration = (object)[
		"AUTHENTICATION_TOKEN" => $_POST["Configuration-AUTHENTICATION_TOKEN"] ?? OpenSSLHexKey(), 
		"MODEL_IDLE_TIMEOUT" => $_POST["Configuration-MODEL_IDLE_TIMEOUT"] ?? "3600", 		
		"CPU" => $_POST["Configuration-CPU"] ?? "4", 
		"MEMORY" => $_POST["Configuration-MEMORY"] ?? "8", 
		"CONTEXT_SIZE" => $_POST["Configuration-CONTEXT_SIZE"] ?? "4096", 
		"PARALLEL_CHAT" => $_POST["Configuration-PARALLEL_CHAT"] ?? "1", 
		"OUTPUT_TOKEN" => $_POST["Configuration-OUTPUT_TOKEN"] ?? "2048", 
		"LOADED_MODEL" => $_POST["Configuration-LOADED_MODEL"] ?? "2", 
		"NETBIRD_MANAGEMENT_URL" => $_POST["Configuration-NETBIRD_MANAGEMENT_URL"] ?? "", 
		"NETBIRD_SETUP_KEY" => $_POST["Configuration-NETBIRD_SETUP_KEY"] ?? "", 
		"NETBIRD_HOSTNAME" => $_POST["Configuration-NETBIRD_HOSTNAME"] ?? "plc-your-server-hostname", 
		"TIANJI_BASE_URL" => $_POST["Configuration-TIANJI_BASE_URL"] ?? "", 
		"TIANJI_FEED_SIGNATURE" => $_POST["Configuration-TIANJI_FEED_SIGNATURE"] ?? "", 
		"TIANJI_FEED_SOURCE" => $_POST["Configuration-TIANJI_FEED_SOURCE"] ?? "PLC / Instance name", 
		"TIANJI_FEED_TAG" => $_POST["Configuration-TIANJI_FEED_TAG"] ?? "'llama.cpp', 'llama', 'portable', 'plc'", 
		"BIND_IP" => $_POST["Configuration-BIND_IP"] ?? "127.0.0.1", 
		"HTTP_PORT" => $_POST["Configuration-HTTP_PORT"] ?? "65496", 
		"HTTPS_PORT" => $_POST["Configuration-HTTPS_PORT"] ?? "65497", 
	];

	if(($_POST["Configuration-btn-Launcher-Download"] ?? false) || ($_POST["Configuration-btn-Launcher-Show"] ?? false)){
		$LauncherFile = "/launcher/" . md5(json_encode($Configuration)) . ".sh";

        $LauncherContent = <<<MULTILINE_OUTPUT
        #!/bin/sh
        # Auto generated shell script to deploy Portable LLaMA.CPP instance

        # Command: curl -fsSL "https://{$_SERVER["SERVER_NAME"]}/plc{$LauncherFile}" | sh

        # Configuration
        AUTHENTICATION_TOKEN="{$Configuration->AUTHENTICATION_TOKEN}"
        MODEL_IDLE_TIMEOUT={$Configuration->MODEL_IDLE_TIMEOUT}

        # Limit
        CPU="\${1:-{$Configuration->CPU}}"
        MEMORY="\${2:-{$Configuration->MEMORY}}g"
        CONTEXT_SIZE=\${3:-{$Configuration->CONTEXT_SIZE}} # Distributed equally across PARALLEL_CHAT
        PARALLEL_CHAT=\${4:-{$Configuration->PARALLEL_CHAT}}
        OUTPUT_TOKEN=\${5:-{$Configuration->OUTPUT_TOKEN}}
        LOADED_MODEL=\${6:-{$Configuration->LOADED_MODEL}}

        # Network
        BIND_IP="{$Configuration->BIND_IP}"
        HTTP_PORT={$Configuration->HTTP_PORT}
        HTTPS_PORT={$Configuration->HTTPS_PORT}

        # VPN / Unified network
        NETBIRD_MANAGEMENT_URL="{$Configuration->NETBIRD_MANAGEMENT_URL}"
        NETBIRD_SETUP_KEY="{$Configuration->NETBIRD_SETUP_KEY}"
        NETBIRD_HOSTNAME="{$Configuration->NETBIRD_HOSTNAME}"

        # Reporting
        TIANJI_BASE_URL="{$Configuration->TIANJI_BASE_URL}"
        TIANJI_FEED_SIGNATURE="{$Configuration->TIANJI_FEED_SIGNATURE}"
        TIANJI_FEED_SOURCE="{$Configuration->TIANJI_FEED_SOURCE}"
        TIANJI_FEED_TAG="{$Configuration->TIANJI_FEED_TAG}"

        # <<<[ EVERYTHING BELOW IS AUTOMATED ]>>> #

        # Image
        CONTAINER_NAME="portable-llama-cpp"
        REPOSITORY_DOMAIN="skjoy2001"
        IMAGE="\${REPOSITORY_DOMAIN}/\${CONTAINER_NAME}:latest"

        # GPU detection
        GPU_FLAG=""
        { command -v nvidia-smi >/dev/null 2>&1 || [ -e /dev/nvidia0 ]; } && GPU_FLAG="--gpus all \$GPU_FLAG"
        ls /dev/dri/renderD* >/dev/null 2>&1 && GPU_FLAG="--device /dev/dri:/dev/dri \$GPU_FLAG"

        # Container
        docker pull \${IMAGE}; \
            docker container rm -f \${CONTAINER_NAME}; \
            docker run -d \${GPU_FLAG} \
            --restart unless-stopped \
            --name \${CONTAINER_NAME} \
            -e AUTHENTICATION_TOKEN="\${AUTHENTICATION_TOKEN}" \
            -e CACHE_UPSTREAM_API_KEY="\${AUTHENTICATION_TOKEN}" \
            -e LLM_ACTIVE_MODEL=\${LOADED_MODEL} \
            -e LLM_API_KEY=\${AUTHENTICATION_TOKEN} \
            -e LLM_CONTEXT_SIZE=\${CONTEXT_SIZE} \
            -e LLM_IDLE_TIMEOUT=\${MODEL_IDLE_TIMEOUT} \
            -e LLM_OUTPUT_TOKEN=\${OUTPUT_TOKEN} \
            -e LLM_PARALLEL_CHAT=\${PARALLEL_CHAT} \
            -e LLM_THREAD=\${CPU} \
            -e NETBIRD_MANAGEMENT_URL="\${NETBIRD_MANAGEMENT_URL}" \
            -e NETBIRD_SETUP_KEY="\${NETBIRD_SETUP_KEY}" \
            -e NETBIRD_HOSTNAME="\${NETBIRD_HOSTNAME}" \
            -e TIANJI_BASE_URL="\${TIANJI_BASE_URL}" \
            -e TIANJI_FEED_SIGNATURE="\${TIANJI_FEED_SIGNATURE}" \
            -e TIANJI_FEED_SOURCE="\${TIANJI_FEED_SOURCE}" \
            -e TIANJI_FEED_TAG="\${TIANJI_FEED_TAG}" \
            -v ./Configuration:/LLaMA.CPP/Configuration \
            -v ./Model:/LLaMA.CPP/Model \
            -v ./NetBird:/var/lib/netbird \
            -v ./SSL:/SSL \
            -p \${BIND_IP}:\${HTTP_PORT}:80 \
            -p \${BIND_IP}:\${HTTPS_PORT}:443 \
            --cap-add=NET_ADMIN \
            --device=/dev/net/tun \
            --cpus "\${CPU}" \
            --memory "\${MEMORY}" \
            --memory-swap "\${MEMORY}" \
            \${IMAGE}

        # Status & documentation
        echo "
        # Portable LLaMA.CPP
        - CPU          : \${CPU}
        - Memory       : \${MEMORY} GB
        - Context size : \${CONTEXT_SIZE} Token
        - Parallel     : \${PARALLEL_CHAT} Chat(s)
        - Output       : \${OUTPUT_TOKEN} Token
        - Loaded model : \${LOADED_MODEL}
        - API URL      : http://127.0.0.1:\${HTTP_PORT}/v1
                         https://127.0.0.1:\${HTTPS_PORT}/v1

        ## Container
        - Log          : docker container logs -f portable-llama-cpp
        - Start        : docker container start portable-llama-cpp
        - Stop         : docker container stop portable-llama-cpp
        - Remove       : docker container rm -f portable-llama-cpp

        ## Image
        - Update       : docker pull skjoy2001/portable-llama-cpp:latest
        - Remove       : docker image rm -f skjoy2001/portable-llama-cpp:latest
        "
        MULTILINE_OUTPUT;

		if($_POST["Configuration-btn-Launcher-Download"] ?? false){
			header("Content-Type: application/x-sh");
			header("Content-Disposition: attachment; filename=\"Edge-deploy-PLC.sh\"");
			header("X-Content-Type-Options: nosniff");
		}

		if($_POST["Configuration-btn-Launcher-Show"] ?? false){
			header("Content-Type: text/plain");

			file_put_contents(__DIR__ . $LauncherFile, $LauncherContent);
			print "===============================[ RUN THIS COMMAND ON THE SERVER ]===============================\n\n";
			print "    curl -fsSL \"https://{$_SERVER["SERVER_NAME"]}/plc{$LauncherFile}\" | sh\n\n";
			print "================================================================================================\n\n";
		}

		print $LauncherContent;

		exit;
	}
?><html>
	<head>
		<style>
			body{background-color: Black; padding: 1em; color: White; font-family: Consolas, Verdana, Tahoma, Arial; font-size: 18px; line-height: 1.62;}
			span, a, form{display: inline-block; box-sizing: border-box;}

			a{color: Orange; text-decoration: none;}
			a:hover{color: Cyan;}

			input, select{border: 1px Grey solid; border-radius: 0.25em; background-color: inherit; padding: 0.25em 0.75em; color: inherit; font-family: inherit; font-size: inherit; line-height: inherit;}
			input:hover, select:hover{border-color: Orange;}
			select, button{cursor: pointer;}

			button{border: 1px Orange solid; border-radius: 0.25em; background-color: inherit; padding: 0.25em 1em; color: Orange; font-family: inherit; font-size: inherit; line-height: inherit;}
			button:hover{background-color: Orange; color: Black;}

			fieldset{border: 1px Grey solid; border-radius: 0.25em;}
			fieldset:hover{border-color: Orange;}
			fieldset > legend{color: inherit; font-weight: bold;}
			fieldset:hover > legend{color: Orange;}

			.LongInput_1{width: 24em;}
			form .ButtonRow{margin-top: 0.5em; border-top: 1px Grey solid; padding-top: 0.5em; text-align: right;}

			.Configuration .Caption{width: 16em;}

			form{display: block;}
			fieldset{display: inline-block;}
			fieldset > legend::before{content: '[ ';}
			fieldset > legend::after{content: ' ]';}
		</style>

		<script>
			function OpenSSLHexKey(Length = 32) {
				const bytes = new Uint8Array(Math.ceil(Length / 2));
				crypto.getRandomValues(bytes);

				return Array.from(bytes, (b) => b.toString(16).padStart(2, "0"))
					.join("")
					.slice(0, Length);
			}

			function SetSelectOption(ID, Value){
				const select = document.getElementById(ID);
				if (!select) return false;

				const target = String(Value);

				for (const option of select.options) {
					if (option.value === target) {
						select.value = target;
						select.dispatchEvent(new Event("change", { bubbles: true }));

						return true;
					}
				}

				return false;
			}
		</script>
	</head>

	<body>
		<form action="" method="post" enctype="multipart/form-data" class="Configuration">
			<h2>
				Portable LLaMA.CPP configurator
				[<a href="https://github.com/SKJoy/portable-llama-cpp" target="_blank">GitHub</a>]
				[<a href="https://hub.docker.com/r/skjoy2001/portable-llama-cpp" target="_blank">Docker Hub</a>]
			</h2>

			<fieldset>
				<legend>Deployment</legend>

				<label>
					<span class="Caption">Authentication token</span>
					<input type="text" name="Configuration-AUTHENTICATION_TOKEN" value="<?=$Configuration->AUTHENTICATION_TOKEN?>" id="Configuration-AUTHENTICATION_TOKEN" required class="LongInput_1">
					<button type="button" onclick="document.getElementById(`Configuration-AUTHENTICATION_TOKEN`).value = OpenSSLHexKey();">Generate</button>
				</label><br>

				<label>
					<span class="Caption">CPU (thread)</span>
					<select name="Configuration-CPU" id="Configuration-CPU">
						<option value="1">1</value>
						<option value="2">2</value>
						<option value="4">4</value>
						<option value="8">8</value>
						<option value="16">16</value>
					</select>
				</label><br>

				<label>
					<span class="Caption">Memory</span>
					<select name="Configuration-MEMORY" id="Configuration-MEMORY">
						<option value="4">4 GB</value>
						<option value="8">8 GB</value>
						<option value="10">10 GB</value>
						<option value="12">12 GB</value>
						<option value="16">16 GB</value>
						<option value="32">32 GB</value>
						<option value="64">64 GB</value>
					</select>
				</label><br>
			</fieldset>
			
			<fieldset>
				<legend>LLM</legend>

				<label>
					<span class="Caption">Model idle timeout</span>
					<select name="Configuration-MODEL_IDLE_TIMEOUT" id="Configuration-MODEL_IDLE_TIMEOUT">
						<option value="300">5 minutes</value>
						<option value="600">10 minutes</value>
						<option value="1800">Half an hour</value>
						<option value="3600">An hour</value>
						<option value="7200">2 hours</value>
					</select>
				</label><br>

				<label>
					<span class="Caption">Context size</span>
					<select name="Configuration-CONTEXT_SIZE" id="Configuration-CONTEXT_SIZE">
						<option value="2048">2 K</value>
						<option value="4096">4 K</value>
						<option value="8192">8 K</value>
						<option value="16384">16 K</value>
						<option value="32768">32 K</value>
						<option value="65536">64 K</value>
						<option value="131072">128 K</value>
						<option value="262144">256 K</value>
					</select>
				</label><br>

				<label>
					<span class="Caption">Parallel chat</span>
					<select name="Configuration-PARALLEL_CHAT" id="Configuration-PARALLEL_CHAT">
						<option value="1">1</value>
						<option value="2">2</value>
						<option value="4">4</value>
						<option value="8">8</value>
						<option value="16">16</value>
					</select>
				</label><br>

				<label>
					<span class="Caption">Output limit</span>
					<select name="Configuration-OUTPUT_TOKEN" id="Configuration-OUTPUT_TOKEN">
						<option value="512">0.5 K</value>
						<option value="1024">1 K</value>
						<option value="2048">2 K</value>
						<option value="4096">4 K</value>
						<option value="8192">8 K</value>
						<option value="16384">16 K</value>
					</select>
				</label><br>

				<label>
					<span class="Caption">Active models</span>
					<select name="Configuration-LOADED_MODEL" id="Configuration-LOADED_MODEL">
						<option value="1">1</value>
						<option value="2">2</value>
						<option value="3">3</value>
						<option value="4">4</value>
					</select>
				</label><br>
			</fieldset>

			<fieldset>
				<legend>Network</legend>

				<label>
					<span class="Caption">Bind IP</span>
					<input type="text" name="Configuration-BIND_IP" value="<?=$Configuration->BIND_IP?>" id="Configuration-BIND_IP" required>
				</label><br>
				
				<label>
					<span class="Caption">HTTP port</span>
					<input type="text" name="Configuration-HTTP_PORT" value="<?=$Configuration->HTTP_PORT?>" id="Configuration-HTTP_PORT" required>
				</label><br>
				
				<label>
					<span class="Caption">HTTPS port</span>
					<input type="text" name="Configuration-HTTPS_PORT" value="<?=$Configuration->HTTPS_PORT?>" id="Configuration-HTTPS_PORT" required>
				</label><br>
			</fieldset>
			
			<fieldset>
				<legend>Netbird</legend>

				<label>
					<span class="Caption">Netbird management URL</span>
					<input type="text" name="Configuration-NETBIRD_MANAGEMENT_URL" value="<?=$Configuration->NETBIRD_MANAGEMENT_URL?>" id="Configuration-NETBIRD_MANAGEMENT_URL" placeholder="https://netbird.piti.cloud" class="LongInput_1">
				</label><br>
			
				<label>
					<span class="Caption">Netbird setup key</span>
					<input type="text" name="Configuration-NETBIRD_SETUP_KEY" value="<?=$Configuration->NETBIRD_SETUP_KEY?>" id="Configuration-NETBIRD_SETUP_KEY" placeholder="Get from Netbird instance" class="LongInput_1">
				</label><br>
				
				<label>
					<span class="Caption">Netbird hostname</span>
					<input type="text" name="Configuration-NETBIRD_HOSTNAME" value="<?=$Configuration->NETBIRD_HOSTNAME?>" id="Configuration-NETBIRD_HOSTNAME" placeholder="plc-instance-name" class="LongInput_1">
				</label><br>
			</fieldset>
			
			<fieldset>
				<legend>Tianji</legend>

				<label>
					<span class="Caption">Tianji base URL</span>
					<input type="text" name="Configuration-TIANJI_BASE_URL" value="<?=$Configuration->TIANJI_BASE_URL?>" id="Configuration-TIANJI_BASE_URL" placeholder="https://monitor.piti.cloud" class="LongInput_1">
				</label><br>
				
				<label>
					<span class="Caption">Tianji feed signature</span>
					<input type="text" name="Configuration-TIANJI_FEED_SIGNATURE" value="<?=$Configuration->TIANJI_FEED_SIGNATURE?>" id="Configuration-TIANJI_FEED_SIGNATURE" placeholder="Get from Tianji instance" class="LongInput_1">
				</label><br>
				
				<label>
					<span class="Caption">Tianji feed source</span>
					<input type="text" name="Configuration-TIANJI_FEED_SOURCE" value="<?=$Configuration->TIANJI_FEED_SOURCE?>" id="Configuration-TIANJI_FEED_SOURCE" placeholder="PLC / Instance name" class="LongInput_1">
				</label><br>
				
				<label>
					<span class="Caption">Tianji feed tag</span>
					<input type="text" name="Configuration-TIANJI_FEED_TAG" value="<?=$Configuration->TIANJI_FEED_TAG?>" id="Configuration-TIANJI_FEED_TAG" class="LongInput_1">
				</label><br>
			</fieldset>

			<div class="ButtonRow">
				<button type="reset">Reset</button>
				<button type="submit" name="Configuration-btn-Launcher-Show" value="True">Show configuration</button>
				<button type="submit" name="Configuration-btn-Launcher-Download" value="True">Download launcher</button>
			</div>
		</form>
	</body>

	<script>
		SetSelectOption(`Configuration-MODEL_IDLE_TIMEOUT`, <?=$Configuration->MODEL_IDLE_TIMEOUT?>);
		SetSelectOption(`Configuration-CPU`, <?=$Configuration->CPU?>);
		SetSelectOption(`Configuration-MEMORY`, <?=$Configuration->MEMORY?>);
		SetSelectOption(`Configuration-CONTEXT_SIZE`, <?=$Configuration->CONTEXT_SIZE?>);
		SetSelectOption(`Configuration-PARALLEL_CHAT`, <?=$Configuration->PARALLEL_CHAT?>);
		SetSelectOption(`Configuration-OUTPUT_TOKEN`, <?=$Configuration->OUTPUT_TOKEN?>);
		SetSelectOption(`Configuration-LOADED_MODEL`, <?=$Configuration->LOADED_MODEL?>);
	</script>
</html>