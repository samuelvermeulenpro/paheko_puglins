{assign var="title" value="HelloAsso — Versements"}

{include file="_head.tpl" title=$title}

{include file="./_menu.tpl" current="cashouts" current_sub=null}

{form_errors}

{if !$list->count()}
	<p class="alert block">Il n'y a aucun versements.</p>
{else}
	{include file="common/dynamic_list_head.tpl"}

		{foreach from=$list->iterate() item="row"}

			<tr>
				<td>{$row.org_name}</td>
				<th class="num"><a>{$row.id}</a></th>
				<td>{$row.creation_date|date:'d/m/Y'}</td>
				<td>{$row.start_date|date:'d/m/Y'} </td>
				<td>{$row.end_date|date:'d/m/Y'}</td>
				<td class="money">{$row.amount|money_currency|raw}</td>
				<td>
					{if $row.id_transaction}
						{link class="num" label=$row.id_transaction href="!acc/transactions/details.php?id=%d"|args:$row.id_transaction}
					{else}
						{linkbutton href="cashout_link_transaction.php?id=%d"|args:$row.id shape="link" label="Lier à une écriture" target="_dialog"}
					{/if}
				</td>
				<td class="actions">
					{if !$row.id_transaction}
						<form method="post" action="">
							{csrf_field key=$csrf_key}
							{button shape="plus" label="Créer l'écriture" name="create_transaction" value=$row.id type="submit"}
						</form>
					{/if}
				</td>
			</tr>

		{/foreach}

		</tbody>
	</table>

	{$list->getHTMLPagination()|raw}
{/if}

{include file="_foot.tpl"}
